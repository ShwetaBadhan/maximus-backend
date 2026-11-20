<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\Interview;
use App\Models\Job;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InterviewImportService
{
    private const CACHE_PREFIX = 'interview_import:';

    private const RESULT_PREFIX = 'interview_import_result:';

    private const CACHE_MINUTES = 30;

    private const MAX_ROWS = 5000;

    private const MAX_BYTES = 10485760;

    private const HEADERS = [
        'Candidate ID',
        'Candidate Email',
        'Job ID',
        'Interview Date',
        'Interview Time',
        'Interview Type (Online / Offline)',
        'Interviewer Name',
        'Interviewer Email',
        'Meeting Link',
        'Interview Location',
        'Interview Notes',
    ];

    private const EDITABLE = [
        'candidate_id',
        'candidate_email',
        'job_id',
        'interview_date',
        'interview_time',
        'interview_type',
        'interviewer_name',
        'interviewer_email',
        'meeting_link',
        'interview_location',
        'interview_notes',
    ];

    private const HEADER_ALIASES = [
        'candidate_id' => 'candidate_id',
        'candidateid' => 'candidate_id',
        'candidate_email' => 'candidate_email',
        'email' => 'candidate_email',
        'job_id' => 'job_id',
        'jobid' => 'job_id',
        'interview_date' => 'interview_date',
        'date' => 'interview_date',
        'interview_time' => 'interview_time',
        'time' => 'interview_time',
        'interview_type' => 'interview_type',
        'interview_type_online_offline' => 'interview_type',
        'type' => 'interview_type',
        'interviewer_name' => 'interviewer_name',
        'interviewer' => 'interviewer_name',
        'interviewer_email' => 'interviewer_email',
        'meeting_link' => 'meeting_link',
        'meeting_url' => 'meeting_link',
        'interview_location' => 'interview_location',
        'location' => 'interview_location',
        'interview_notes' => 'interview_notes',
        'notes' => 'interview_notes',
    ];

    private const REQUIRED_HEADERS = [
        'candidate_id',
        'candidate_email',
        'job_id',
        'interview_date',
        'interview_time',
        'interview_type',
        'interviewer_name',
    ];

    public function __construct(private readonly InterviewService $interviewService)
    {
    }

    public function template(): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, self::HEADERS);
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $content;
    }

    public function preview(UploadedFile $file, int $userId): array
    {
        if ($file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages(['file' => ['The import file must not exceed 10 MB.']]);
        }

        $rows = $this->parseCsv($file);
        $validated = $this->validateRows($rows);
        $token = (string) Str::uuid();

        Cache::put($this->cacheKey($token), [
            'user_id' => $userId,
            'rows' => $validated['rows'],
            'summary' => $validated['summary'],
            'expires_at' => now()->addMinutes(self::CACHE_MINUTES)->toIso8601String(),
        ], now()->addMinutes(self::CACHE_MINUTES));

        return [
            'token' => $token,
            'rows' => $validated['rows'],
            'summary' => $validated['summary'],
            'expires_at' => now()->addMinutes(self::CACHE_MINUTES)->toIso8601String(),
        ];
    }

    public function revalidate(string $token, int $userId, array $rows = [], array $removedRowNumbers = []): array
    {
        $cached = $this->cachedPreview($token, $userId);
        $overrides = collect($rows)->keyBy('row_number');
        $removed = array_map('intval', $removedRowNumbers);

        $source = [];

        foreach ($cached['rows'] as $row) {
            $rowNumber = (int) $row['row_number'];

            if (in_array($rowNumber, $removed, true)) {
                continue;
            }

            $data = $row['data'];

            if ($overrides->has($rowNumber)) {
                $override = $overrides->get($rowNumber);
                $override = is_array($override['data'] ?? null) ? $override['data'] : [];

                foreach (self::EDITABLE as $field) {
                    if (array_key_exists($field, $override)) {
                        $data[$field] = $override[$field];
                    }
                }
            }

            $source[] = ['row_number' => $rowNumber, 'data' => $data];
        }

        $validated = $this->validateRows($source);

        Cache::put($this->cacheKey($token), [
            'user_id' => $cached['user_id'],
            'rows' => $validated['rows'],
            'summary' => $validated['summary'],
            'expires_at' => now()->addMinutes(self::CACHE_MINUTES)->toIso8601String(),
        ], now()->addMinutes(self::CACHE_MINUTES));

        return [
            'token' => $token,
            'rows' => $validated['rows'],
            'summary' => $validated['summary'],
            'expires_at' => now()->addMinutes(self::CACHE_MINUTES)->toIso8601String(),
        ];
    }

    public function commit(string $token, int $userId, bool $notify = true): array
    {
        $cached = $this->cachedPreview($token, $userId);

        $source = array_map(
            fn (array $row) => ['row_number' => $row['row_number'], 'data' => $row['data']],
            $cached['rows']
        );

        $validated = $this->validateRows($source);
        $batchId = 'INT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        $failures = [];
        $created = [];
        $scheduled = 0;
        $failed = 0;
        $skipped = 0;
        $emailsSent = 0;
        $emailsFailed = 0;
        $emailsSkipped = 0;
        $failedEmailIds = [];

        DB::transaction(function () use (
            $validated,
            $batchId,
            $notify,
            &$failures,
            &$created,
            &$scheduled,
            &$failed,
            &$skipped,
            &$emailsSent,
            &$emailsFailed,
            &$emailsSkipped,
            &$failedEmailIds
        ) {
            foreach ($validated['rows'] as $row) {
                if ($row['status'] !== 'valid') {
                    $skipped++;
                    $failures[] = $this->failure($row, 'skipped', $row['errors'][0] ?? 'Row is not schedulable.');

                    continue;
                }

                $application = Application::query()
                    ->with(['candidate.user', 'job.company'])
                    ->find($row['resolved']['application_id']);

                if ($application === null) {
                    $failed++;
                    $failures[] = $this->failure($row, 'failed', 'Application no longer exists.');

                    continue;
                }

                $issue = $this->interviewService->schedulingIssue([
                    'application_id' => $application->id,
                    'interview_date' => $row['data']['interview_date'],
                    'interview_time' => $row['data']['interview_time'],
                    'duration_minutes' => 30,
                    'interviewer_user_id' => $row['resolved']['interviewer_user_id'] ?? null,
                    'interviewer_email' => $row['data']['interviewer_email'] ?? null,
                    'interviewer_name' => $row['data']['interviewer_name'] ?? null,
                ]);

                if ($issue !== null) {
                    $failed++;
                    $failures[] = $this->failure($row, 'failed', $issue);

                    continue;
                }

                $interview = $this->interviewService->createFromApplication($application, [
                    'interview_date' => $row['data']['interview_date'],
                    'interview_time' => $row['data']['interview_time'],
                    'duration_minutes' => 30,
                    'type' => $row['resolved']['type'],
                    'interviewer_name' => $row['data']['interviewer_name'],
                    'interviewer_email' => $row['data']['interviewer_email'] ?? null,
                    'interviewer_user_id' => $row['resolved']['interviewer_user_id'] ?? null,
                    'interviewer_ids' => array_values(array_filter([$row['resolved']['interviewer_user_id'] ?? null])),
                    'meeting_link' => $row['data']['meeting_link'] ?? null,
                    'location' => $row['data']['interview_location'] ?? null,
                    'notes' => $row['data']['interview_notes'] ?? null,
                    'status' => InterviewStatus::Scheduled->value,
                ], $batchId);

                if ($application->status === ApplicationStatus::Shortlisted) {
                    $this->interviewService->advanceToInterview($application);
                }

                if ($notify) {
                    $email = $this->interviewService->sendInvitation($interview);

                    if ($email['status'] === 'sent') {
                        $emailsSent++;
                    } elseif ($email['status'] === 'failed') {
                        $emailsFailed++;
                        $failedEmailIds[] = $interview->interview_id;
                        $failures[] = $this->failure($row, 'email', 'Interview was scheduled but the invitation email failed.', [
                            'interview_id' => $interview->interview_id,
                        ]);
                    } else {
                        $emailsSkipped++;
                    }
                }

                $scheduled++;
                $created[] = $interview->interview_id;
            }
        });

        $result = [
            'token' => $token,
            'batch_id' => $batchId,
            'total' => count($validated['rows']),
            'scheduled' => $scheduled,
            'failed' => $failed,
            'skipped' => $skipped,
            'emails_sent' => $emailsSent,
            'emails_failed' => $emailsFailed,
            'emails_skipped' => $emailsSkipped,
            'failed_email_interview_ids' => array_values(array_unique($failedEmailIds)),
            'failures' => $failures,
            'interviews' => $created,
        ];

        Cache::put($this->resultKey($token), [
            'user_id' => $userId,
            'result' => $result,
        ], now()->addMinutes(self::CACHE_MINUTES));

        return $result;
    }

    public function failuresCsv(string $token, int $userId): ?string
    {
        $result = $this->cachedResult($token, $userId);
        $failures = $result['failures'] ?? [];

        if ($failures === []) {
            return null;
        }

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, [...self::HEADERS, 'Status', 'Errors', 'Interview ID']);

        foreach ($failures as $failure) {
            $data = $failure['data'] ?? [];
            fputcsv($stream, [
                $data['candidate_id'] ?? '',
                $data['candidate_email'] ?? '',
                $data['job_id'] ?? '',
                $data['interview_date'] ?? '',
                $data['interview_time'] ?? '',
                $data['interview_type'] ?? '',
                $data['interviewer_name'] ?? '',
                $data['interviewer_email'] ?? '',
                $data['meeting_link'] ?? '',
                $data['interview_location'] ?? '',
                $data['interview_notes'] ?? '',
                $failure['kind'] ?? '',
                $failure['message'] ?? '',
                $failure['interview_id'] ?? '',
            ]);
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $content;
    }

    public function resendFailures(string $token, int $userId): array
    {
        $cached = $this->cachedResult($token, $userId);
        $result = $cached['result'];
        $ids = $result['failed_email_interview_ids'] ?? [];
        $sent = 0;
        $failed = 0;
        $skipped = 0;
        $remaining = [];

        foreach ($ids as $interviewId) {
            $interview = Interview::query()->where('interview_id', $interviewId)->first();

            if ($interview === null) {
                continue;
            }

            $email = $this->interviewService->sendInvitation($interview);

            if ($email['status'] === 'sent') {
                $sent++;
            } elseif ($email['status'] === 'failed') {
                $failed++;
                $remaining[] = $interviewId;
            } else {
                $skipped++;
                $remaining[] = $interviewId;
            }
        }

        $result['emails_sent'] = (int) ($result['emails_sent'] ?? 0) + $sent;
        $result['emails_failed'] = $failed;
        $result['emails_skipped'] = (int) ($result['emails_skipped'] ?? 0) + $skipped;
        $result['failed_email_interview_ids'] = array_values(array_unique($remaining));

        Cache::put($this->resultKey($token), [
            'user_id' => $userId,
            'result' => $result,
        ], now()->addMinutes(self::CACHE_MINUTES));

        return [
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => $skipped,
            'failed_email_interview_ids' => $result['failed_email_interview_ids'],
            'result' => $result,
        ];
    }

    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => ['The import file could not be read.']]);
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = $this->detectDelimiter((string) $firstLine);

        $headers = fgetcsv($handle, 0, $delimiter);

        if ($headers === false || $headers === [null]) {
            fclose($handle);

            throw ValidationException::withMessages(['file' => ['The import file is empty.']]);
        }

        $headers = array_map(fn ($header, $index) => $this->normalizeHeader((string) $header, $index === 0), $headers, array_keys($headers));
        $missing = array_diff(self::REQUIRED_HEADERS, $headers);

        if ($missing !== []) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => ['Missing required columns: '.implode(', ', $missing).'.'],
            ]);
        }

        $rows = [];
        $rowNumber = 1;

        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rowNumber++;

            if ($this->rowIsEmpty($values)) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file' => ['The import file must not contain more than 5000 rows.'],
                ]);
            }

            $data = [];

            foreach ($headers as $index => $header) {
                if ($header !== '') {
                    $data[$header] = trim((string) ($values[$index] ?? ''));
                }
            }

            $rows[] = ['row_number' => $rowNumber, 'data' => $data];
        }

        fclose($handle);

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => ['The import file does not contain any data rows.']]);
        }

        return $rows;
    }

    private function detectDelimiter(string $line): string
    {
        $candidates = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($candidates);

        return (string) array_key_first($candidates);
    }

    private function normalizeHeader(string $header, bool $stripBom = false): string
    {
        if ($stripBom) {
            $header = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        }

        $key = strtolower(trim($header));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? '';
        $key = trim($key, '_');

        return self::HEADER_ALIASES[$key] ?? $key;
    }

    private function rowIsEmpty(array $values): bool
    {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function validateRows(array $source): array
    {
        $rows = [];
        $scheduledRows = [];
        $seen = [];
        $summary = [
            'total' => 0,
            'valid' => 0,
            'invalid' => 0,
            'duplicates' => 0,
            'conflicts' => 0,
            'ready_to_schedule' => 0,
        ];

        foreach ($source as $sourceRow) {
            $data = [];

            foreach (self::EDITABLE as $field) {
                $data[$field] = trim((string) ($sourceRow['data'][$field] ?? ''));
            }

            $row = [
                'row_number' => (int) $sourceRow['row_number'],
                'status' => 'valid',
                'errors' => [],
                'data' => $data,
                'resolved' => [],
            ];

            $date = $this->normalizeDate($data['interview_date']);

            if ($date === null) {
                $row['errors'][] = 'Interview date is invalid.';
            }

            $time = $this->normalizeTime($data['interview_time']);

            if ($time === null) {
                $row['errors'][] = 'Interview time is invalid.';
            }

            $type = $this->normalizeType($data['interview_type']);

            if ($type === null) {
                $row['errors'][] = 'Interview type must be Online or Offline.';
            }

            if ($data['candidate_id'] === '') {
                $row['errors'][] = 'Candidate ID is required.';
            }

            if ($data['candidate_email'] === '' || ! filter_var($data['candidate_email'], FILTER_VALIDATE_EMAIL)) {
                $row['errors'][] = 'A valid candidate email is required.';
            }

            if ($data['job_id'] === '') {
                $row['errors'][] = 'Job ID is required.';
            }

            if ($data['interviewer_name'] === '') {
                $row['errors'][] = 'Interviewer name is required.';
            }

            if ($data['interviewer_email'] !== '' && ! filter_var($data['interviewer_email'], FILTER_VALIDATE_EMAIL)) {
                $row['errors'][] = 'Interviewer email is invalid.';
            }

            if ($type === InterviewType::Video->value) {
                if ($data['meeting_link'] === '') {
                    $row['errors'][] = 'A meeting link is required for online interviews.';
                } elseif (! filter_var($data['meeting_link'], FILTER_VALIDATE_URL)) {
                    $row['errors'][] = 'The meeting link is invalid.';
                }
            }

            if ($type === InterviewType::InPerson->value && $data['interview_location'] === '') {
                $row['errors'][] = 'A location is required for offline interviews.';
            }

            $candidate = null;
            $job = null;
            $application = null;

            if ($data['candidate_id'] !== '') {
                $candidate = $this->findCandidate($data['candidate_id']);

                if ($candidate === null) {
                    $row['errors'][] = 'Candidate not found.';
                } elseif (strcasecmp((string) $candidate->user?->email, $data['candidate_email']) !== 0) {
                    $row['errors'][] = 'Candidate email does not match the candidate on record.';
                }
            }

            if ($data['job_id'] !== '') {
                $job = $this->findJob($data['job_id']);

                if ($job === null) {
                    $row['errors'][] = 'Job not found.';
                }
            }

            if ($candidate !== null && $job !== null) {
                $application = Application::query()
                    ->with(['candidate.user', 'job.company'])
                    ->where('candidate_id', $candidate->id)
                    ->where('job_id', $job->id)
                    ->latest('id')
                    ->first();

                if ($application === null) {
                    $row['errors'][] = 'No application was found for this candidate and job.';
                } elseif ($application->status === ApplicationStatus::Withdrawn) {
                    $row['errors'][] = 'The application has been withdrawn.';
                }
            }

            $interviewerUserId = null;

            if ($data['interviewer_email'] !== '') {
                $interviewer = User::query()
                    ->whereRaw('LOWER(email) = ?', [mb_strtolower($data['interviewer_email'])])
                    ->first();
                $interviewerUserId = $interviewer?->id;
            }

            $row['resolved'] = [
                'application_id' => $application?->id,
                'application_business_id' => $application?->application_id,
                'candidate_business_id' => $candidate?->candidate_id,
                'candidate_name' => $candidate?->user?->name,
                'candidate_email' => $candidate?->user?->email,
                'job_business_id' => $job?->job_id,
                'job_title' => $job?->title,
                'company_name' => $job?->company?->name,
                'type' => $type,
                'interviewer_user_id' => $interviewerUserId,
            ];

            if ($row['errors'] !== []) {
                $row['status'] = 'invalid';
            } else {
                $data['interview_date'] = $date;
                $data['interview_time'] = $time;
                $duplicateKey = $application->id.'|'.$date.'|'.$time;

                if (isset($seen[$duplicateKey])) {
                    $row['status'] = 'duplicate';
                    $row['errors'][] = 'This candidate already has an interview at the same date and time in this import.';
                } else {
                    $issue = $this->interviewService->schedulingIssue([
                        'application_id' => $application->id,
                        'interview_date' => $date,
                        'interview_time' => $time,
                        'duration_minutes' => 30,
                        'interviewer_user_id' => $interviewerUserId,
                        'interviewer_email' => $data['interviewer_email'],
                        'interviewer_name' => $data['interviewer_name'],
                    ], $scheduledRows);

                    if ($issue !== null) {
                        if (Str::contains($issue, ['already exists', 'same date'])) {
                            $row['status'] = 'duplicate';
                        } else {
                            $row['status'] = 'conflict';
                        }

                        $row['errors'][] = $issue;
                    } else {
                        $seen[$duplicateKey] = true;
                        $startsAt = Carbon::parse($date.' '.$time);
                        $scheduledRows[] = [
                            'starts_at' => $startsAt,
                            'ends_at' => $startsAt->copy()->addMinutes(30),
                            'interviewer_user_id' => $interviewerUserId,
                            'interviewer_email' => $data['interviewer_email'],
                            'interviewer_name' => $data['interviewer_name'],
                        ];
                    }
                }
            }

            if ($row['status'] === 'valid') {
                $summary['valid']++;
                $summary['ready_to_schedule']++;
            } elseif ($row['status'] === 'invalid') {
                $summary['invalid']++;
            } elseif ($row['status'] === 'duplicate') {
                $summary['duplicates']++;
            } else {
                $summary['conflicts']++;
            }

            $summary['total']++;
            $rows[] = $row;
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    private function findCandidate(string $identifier): ?Candidate
    {
        $identifier = trim($identifier);

        if (preg_match('/^CAN[-\s]?(\d+)$/i', $identifier, $matches)) {
            return Candidate::query()
                ->with('user')
                ->where('candidate_id', 'CAN-'.str_pad($matches[1], 6, '0', STR_PAD_LEFT))
                ->first();
        }

        if (ctype_digit($identifier)) {
            $candidate = Candidate::query()
                ->with('user')
                ->where('candidate_id', 'CAN-'.str_pad($identifier, 6, '0', STR_PAD_LEFT))
                ->first();

            return $candidate ?? Candidate::query()->with('user')->find((int) $identifier);
        }

        return Candidate::query()->with('user')->where('candidate_id', $identifier)->first();
    }

    private function findJob(string $identifier): ?Job
    {
        $identifier = trim($identifier);

        if (preg_match('/^JOB[-\s]?(\d+)$/i', $identifier, $matches)) {
            return Job::query()
                ->with('company')
                ->where('job_id', 'JOB-'.str_pad($matches[1], 6, '0', STR_PAD_LEFT))
                ->first();
        }

        if (ctype_digit($identifier)) {
            $job = Job::query()
                ->with('company')
                ->where('job_id', 'JOB-'.str_pad($identifier, 6, '0', STR_PAD_LEFT))
                ->first();

            return $job ?? Job::query()->with('company')->find((int) $identifier);
        }

        return Job::query()->with('company')->where('job_id', $identifier)->first();
    }

    private function normalizeDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);

                if ($date !== false) {
                    return $date->toDateString();
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    private function normalizeTime(string $value): ?string
    {
        $value = strtoupper(trim($value));

        if ($value === '') {
            return null;
        }

        foreach (['H:i', 'H:i:s', 'G:i', 'G:i:s', 'g:i A', 'g:iA'] as $format) {
            try {
                $time = Carbon::createFromFormat($format, $value);

                if ($time !== false) {
                    return $time->format('H:i');
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    private function normalizeType(string $value): ?string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z]+/', '_', $value) ?? '';
        $value = trim($value, '_');

        return match ($value) {
            'online', 'video', 'virtual' => InterviewType::Video->value,
            'offline', 'in_person', 'inperson', 'onsite', 'on_site' => InterviewType::InPerson->value,
            'phone', 'telephone' => InterviewType::Phone->value,
            'technical', 'tech' => InterviewType::Technical->value,
            default => null,
        };
    }

    private function cachedPreview(string $token, int $userId): array
    {
        $cached = Cache::get($this->cacheKey($token));

        if (! is_array($cached) || (int) ($cached['user_id'] ?? 0) !== $userId) {
            abort(410, 'This import preview has expired. Please upload the file again.');
        }

        return $cached;
    }

    private function cachedResult(string $token, int $userId): array
    {
        $cached = Cache::get($this->resultKey($token));

        if (! is_array($cached) || (int) ($cached['user_id'] ?? 0) !== $userId) {
            abort(404, 'This import result is no longer available.');
        }

        return $cached;
    }

    private function failure(array $row, string $kind, string $message, array $extra = []): array
    {
        return [
            'row_number' => $row['row_number'],
            'kind' => $kind,
            'status' => $row['status'],
            'message' => $message,
            'data' => $row['data'],
            'resolved' => $row['resolved'],
            ...$extra,
        ];
    }

    private function cacheKey(string $token): string
    {
        return self::CACHE_PREFIX.$token;
    }

    private function resultKey(string $token): string
    {
        return self::RESULT_PREFIX.$token;
    }
}
