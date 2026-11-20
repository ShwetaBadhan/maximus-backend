<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Http\Resources\AdminInterviewResource;
use App\Models\Application;
use App\Models\Interview;
use App\Models\User;
use App\Support\EmailTemplates;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InterviewService
{
    public function __construct(
        private readonly EmailService $emailService,
        private readonly ApplicationService $applicationService,
        private readonly AuditService $auditService,
    ) {
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Interview::query()
            ->with(['application.candidate.user', 'application.job.company', 'interviewer', 'creator']);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('interview_id', 'like', "%{$search}%")
                    ->orWhereHas('application.candidate.user', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('application.job', fn ($job) => $job->where('title', 'like', "%{$search}%"))
                    ->orWhere('interviewer_name', 'like', "%{$search}%")
                    ->orWhere('interviewer_email', 'like', "%{$search}%");
            });
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['type'] ?? null)) {
            $query->where('type', $filters['type']);
        }

        if (filled($filters['interviewer_user_id'] ?? null)) {
            $query->where('interviewer_user_id', $filters['interviewer_user_id']);
        }

        if (filled($filters['date_from'] ?? null)) {
            $query->whereDate('interview_date', '>=', $filters['date_from']);
        }

        if (filled($filters['date_to'] ?? null)) {
            $query->whereDate('interview_date', '<=', $filters['date_to']);
        }

        if (($filters['upcoming'] ?? null) === '1') {
            $query->upcoming();
        }

        if (filled($filters['application_id'] ?? null)) {
            $query->where('application_id', $filters['application_id']);
        }

        if (filled($filters['batch_id'] ?? null)) {
            $query->where('batch_id', $filters['batch_id']);
        }

        $direction = strtolower($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy('interview_date', $direction)
            ->orderBy('interview_time', $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Interview
    {
        $data = $this->normalizeSchedule($data);
        $application = Application::query()
            ->with(['candidate.user', 'job.company'])
            ->findOrFail($data['application_id']);

        $issue = $this->schedulingIssue([
            'application_id' => $application->id,
            ...$data,
        ]);

        if ($issue !== null) {
            throw ValidationException::withMessages(['interview_time' => [$issue]]);
        }

        return DB::transaction(function () use ($data, $application) {
            $interview = $this->createFromApplication($application, $data);

            if (($data['notify'] ?? true)) {
                $this->sendInvitation($interview);
            }

            $this->auditService->log('interview.created', $interview, 'Interview scheduled', [
                'application_id' => $application->id,
            ]);

            return $interview->refresh()->load([
                'application.candidate.user',
                'application.job.company',
                'interviewer',
            ]);
        });
    }

    public function createFromApplication(Application $application, array $data, ?string $batchId = null): Interview
    {        $data = $this->normalizeSchedule($data);
        $startsAt = Carbon::parse($data['interview_date'].' '.$data['interview_time']);

        return Interview::query()->create([
            'application_id' => $application->id,
            'interview_date' => $data['interview_date'],
            'interview_time' => $data['interview_time'],
            'duration_minutes' => $data['duration_minutes'],
            'type' => $data['type'] ?? InterviewType::Video->value,
            'interviewer_name' => $data['interviewer_name'] ?? null,
            'interviewer_email' => $data['interviewer_email'] ?? null,
            'interviewer_user_id' => $data['interviewer_user_id'] ?? ($data['interviewer_ids'][0] ?? null),
            'interviewer_ids' => $data['interviewer_ids'] ?? [],
            'meeting_link' => $data['meeting_link'] ?? null,
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes($data['duration_minutes']),
            'batch_id' => $batchId,
            'status' => $data['status'] ?? InterviewStatus::Scheduled->value,
            'created_by' => auth()->id(),
        ]);
    }

    public function advanceToInterview(Application $application, string $note = 'Interview scheduled.'): void
    {
        if ($application->status === ApplicationStatus::Shortlisted) {
            $this->applicationService->updateStatus($application, ApplicationStatus::Interview, $note);
        }
    }

    public function schedulingIssue(array $data, array $otherInterviews = [], ?int $ignoreId = null): ?string
    {
        if (blank($data['application_id'] ?? null) || blank($data['interview_date'] ?? null) || blank($data['interview_time'] ?? null)) {
            return null;
        }

        $data = $this->normalizeSchedule($data);
        $startsAt = Carbon::parse($data['interview_date'].' '.$data['interview_time']);
        $endsAt = $startsAt->copy()->addMinutes($data['duration_minutes']);

        $duplicate = Interview::query()
            ->where('application_id', $data['application_id'])
            ->where('interview_date', $data['interview_date'])
            ->where('interview_time', $data['interview_time'])
            ->where('status', InterviewStatus::Scheduled->value)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($duplicate) {
            return 'A scheduled interview already exists for this application at this time.';
        }

        $identities = $this->interviewerIdentities($data);

        if ($identities['ids'] === [] && $identities['emails'] === [] && $identities['names'] === []) {
            return null;
        }

        $conflict = Interview::query()
            ->where('interview_date', $data['interview_date'])
            ->where('status', InterviewStatus::Scheduled->value)
            ->whereNotNull('starts_at')
            ->whereNotNull('ends_at')
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where(function ($query) use ($identities) {
                if ($identities['ids'] !== []) {
                    $query->whereIn('interviewer_user_id', $identities['ids']);
                }

                foreach ($identities['emails'] as $email) {
                    $query->orWhereRaw('LOWER(interviewer_email) = ?', [$email]);
                }

                foreach ($identities['names'] as $name) {
                    $query->orWhereRaw('LOWER(interviewer_name) = ?', [$name]);
                }
            })
            ->exists();

        if ($conflict) {
            return 'The interviewer already has an overlapping interview at this time.';
        }

        foreach ($otherInterviews as $other) {
            $otherStart = Carbon::parse($other['starts_at'] ?? $other['interview_date'].' '.$other['interview_time']);
            $otherEnd = Carbon::parse($other['ends_at'] ?? $otherStart->copy()->addMinutes((int) ($other['duration_minutes'] ?? 30)));

            if ($otherStart >= $endsAt || $otherEnd <= $startsAt) {
                continue;
            }

            $otherIdentities = $this->interviewerIdentities($other);

            if ($this->identitiesOverlap($identities, $otherIdentities)) {
                return 'The interviewer already has an overlapping interview in this import.';
            }
        }

        return null;
    }

    public function bulkCreate(array $data): array
    {
        $data = $this->normalizeSchedule($data);
        $applications = Application::query()
            ->with(['candidate.user', 'job.company'])
            ->whereIn('id', $data['application_ids'])
            ->get()
            ->keyBy('id');

        $batchId = 'INT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        $created = [];
        $skipped = [];
        $errors = [];
        $emailsSent = 0;
        $emailsFailed = 0;

        DB::transaction(function () use (
            $applications,
            $data,
            $batchId,
            &$created,
            &$skipped,
            &$errors,
            &$emailsSent,
            &$emailsFailed
        ) {
            foreach ($data['application_ids'] as $applicationId) {
                $application = $applications->get($applicationId);

                if ($application === null) {
                    $errors[] = ['application_id' => $applicationId, 'message' => 'Application not found.'];

                    continue;
                }

                $issue = $this->schedulingIssue([
                    'application_id' => $application->id,
                    ...$data,
                ]);

                if ($issue !== null) {
                    $skipped[] = [
                        'application_id' => $application->id,
                        'application_id_label' => $application->application_id,
                        'message' => $issue,
                    ];

                    continue;
                }

                $interview = $this->createFromApplication($application, $data, $batchId);

                if ($application->status === ApplicationStatus::Shortlisted) {
                    $this->applicationService->updateStatus(
                        $application,
                        ApplicationStatus::Interview,
                        'Interview scheduled in bulk.'
                    );
                }

                if (($data['notify'] ?? true)) {
                    $email = $this->sendInvitation($interview);

                    if ($email['status'] === 'sent') {
                        $emailsSent++;
                    } elseif ($email['status'] === 'failed') {
                        $emailsFailed++;
                    }
                }

                $created[] = $interview->refresh()->load([
                    'application.candidate.user',
                    'application.job.company',
                    'interviewer',
                    'creator',
                ]);
            }
        });

        $this->auditService->log('interview.bulk_created', null, 'Bulk interviews scheduled', [
            'batch_id' => $batchId,
            'created' => count($created),
            'skipped' => count($skipped),
            'failed' => count($errors),
        ]);

        return [
            'batch_id' => $batchId,
            'total' => count($data['application_ids']),
            'created' => count($created),
            'skipped' => count($skipped),
            'failed' => count($errors),
            'emails_sent' => $emailsSent,
            'emails_failed' => $emailsFailed,
            'errors' => $errors,
            'skipped_applications' => $skipped,
            'interviews' => AdminInterviewResource::collection($created)->resolve(),
        ];
    }

    public function update(Interview $interview, array $data): Interview
    {
        $scheduleFields = [
            'interview_date',
            'interview_time',
            'duration_minutes',
            'interviewer_name',
            'interviewer_email',
            'interviewer_user_id',
            'interviewer_ids',
        ];

        $scheduleTouched = collect($scheduleFields)->contains(
            fn (string $field) => array_key_exists($field, $data)
        );

        $status = (string) ($data['status'] ?? $interview->status->value);

        if ($scheduleTouched && $status === InterviewStatus::Scheduled->value) {
            $issue = $this->schedulingIssue([
                'application_id' => $interview->application_id,
                'interview_date' => $data['interview_date'] ?? $interview->interview_date?->toDateString(),
                'interview_time' => $data['interview_time'] ?? $interview->interview_time,
                'duration_minutes' => $data['duration_minutes'] ?? $interview->duration_minutes,
                'interviewer_name' => $data['interviewer_name'] ?? $interview->interviewer_name,
                'interviewer_email' => $data['interviewer_email'] ?? $interview->interviewer_email,
                'interviewer_user_id' => $data['interviewer_user_id'] ?? $interview->interviewer_user_id,
                'interviewer_ids' => $data['interviewer_ids'] ?? [],
            ], [], $interview->id);

            if ($issue !== null) {
                throw ValidationException::withMessages(['interview_time' => [$issue]]);
            }
        }

        $originalDate = $interview->interview_date?->toDateString();
        $originalTime = $interview->interview_time;

        $interview->update(array_filter([
            'interview_date' => $data['interview_date'] ?? null,
            'interview_time' => $data['interview_time'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'type' => $data['type'] ?? null,
            'interviewer_name' => $data['interviewer_name'] ?? null,
            'interviewer_email' => $data['interviewer_email'] ?? null,
            'interviewer_user_id' => $data['interviewer_user_id'] ?? null,
            'interviewer_ids' => $data['interviewer_ids'] ?? null,
            'meeting_link' => $data['meeting_link'] ?? null,
            'location' => $data['location'] ?? null,
            'notes' => $data['notes'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'status' => $data['status'] ?? null,
        ], fn ($value) => $value !== null));

        if (array_key_exists('interview_date', $data) || array_key_exists('interview_time', $data) || array_key_exists('duration_minutes', $data)) {
            $interview->refresh();
            $startsAt = Carbon::parse($interview->interview_date->toDateString().' '.$interview->interview_time);
            $interview->forceFill([
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes((int) $interview->duration_minutes),
            ])->save();
        }

        $interview->refresh();

        $scheduleChanged = $originalDate !== $interview->interview_date?->toDateString()
            || $originalTime !== $interview->interview_time;

        if ($scheduleChanged && $interview->status === InterviewStatus::Scheduled) {
            $this->sendInvitation($interview, EmailTemplates::INTERVIEW_UPDATED);
        }

        $this->auditService->log('interview.updated', $interview, 'Interview updated');

        return $interview->refresh()->load(['application.candidate.user', 'application.job.company', 'interviewer']);
    }

    public function updateStatus(Interview $interview, InterviewStatus $status): Interview
    {
        if ($interview->status === $status) {
            return $interview;
        }

        $interview->forceFill(['status' => $status->value])->save();

        if ($status !== InterviewStatus::Completed) {
            $this->sendInvitation($interview->refresh(), EmailTemplates::INTERVIEW_UPDATED);
        }

        $this->auditService->log('interview.status_changed', $interview, "Interview status changed to {$status->label()}", [
            'status' => $status->value,
        ]);

        return $interview->refresh()->load(['application.candidate.user', 'application.job.company', 'interviewer']);
    }

    public function delete(Interview $interview): void
    {
        $interview->delete();

        $this->auditService->log('interview.deleted', $interview, 'Interview deleted');
    }

    public function calendar(array $filters = []): array
    {
        $start = filled($filters['start'] ?? null)
            ? Carbon::parse($filters['start'])->startOfDay()
            : now()->startOfMonth()->startOfWeek();

        $end = filled($filters['end'] ?? null)
            ? Carbon::parse($filters['end'])->endOfDay()
            : now()->endOfMonth()->endOfWeek();

        return Interview::query()
            ->with(['application.candidate.user', 'application.job'])
            ->whereBetween('interview_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('interview_date')
            ->orderBy('interview_time')
            ->get()
            ->map(fn (Interview $interview) => [
                'id' => $interview->id,
                'interview_id' => $interview->interview_id,
                'title' => ($interview->application?->candidate?->user?->name ?? 'Candidate')
                    .' - '.($interview->application?->job?->title ?? 'Interview'),
                'date' => $interview->interview_date?->toDateString(),
                'time' => $interview->interview_time,
                'status' => $interview->status->value,
                'type' => $interview->type->value,
                'application_id' => $interview->application_id,
                'interviewer_email' => $interview->interviewer_email,
            ])
            ->all();
    }

    public function sendInvitation(Interview $interview, string $template = EmailTemplates::INTERVIEW_INVITATION): array
    {
        $interview->loadMissing(['application.candidate.user', 'application.job.company']);

        $application = $interview->application;
        $user = $application?->candidate?->user;

        if ($application === null || $user === null) {
            return ['status' => 'skipped', 'email_log_id' => null];
        }

        $type = $interview->type instanceof InterviewType
            ? $interview->type
            : InterviewType::from((string) $interview->type);

        $log = $this->emailService->queue($template, $user, [
            'interview_id' => $interview->interview_id,
            'job_title' => $application->job?->title,
            'company_name' => $application->job?->company?->name,
            'interview_date' => $interview->interview_date?->format('F j, Y'),
            'interview_time' => $interview->interview_time,
            'interview_type' => $type->label(),
            'interviewer' => $interview->interviewer_name,
            'interviewer_email' => $interview->interviewer_email,
            'meeting_link' => $interview->meeting_link,
            'interview_location' => $interview->meeting_link ?: $interview->location,
            'notes' => $interview->notes,
            'status' => $interview->status instanceof InterviewStatus
                ? $interview->status->label()
                : (string) $interview->status,
            'portal_url' => route('applications.index'),
        ], $interview);

        if ($log === null) {
            return ['status' => 'skipped', 'email_log_id' => null];
        }

        return [
            'status' => $log->status === 'failed' ? 'failed' : 'sent',
            'email_log_id' => $log->id,
        ];
    }

    private function normalizeSchedule(array $data): array
    {
        if (filled($data['interview_date'] ?? null)) {
            $data['interview_date'] = Carbon::parse((string) $data['interview_date'])->toDateString();
        }

        if (filled($data['interview_time'] ?? null)) {
            $data['interview_time'] = substr((string) $data['interview_time'], 0, 5);
        }

        $data['duration_minutes'] = max(5, (int) ($data['duration_minutes'] ?? 30));

        return $data;
    }

    private function interviewerIdentities(array $data): array
    {
        $ids = collect(array_merge(
            [$data['interviewer_user_id'] ?? null],
            $data['interviewer_ids'] ?? []
        ))->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        $email = mb_strtolower(trim((string) ($data['interviewer_email'] ?? '')));
        $name = mb_strtolower(trim((string) ($data['interviewer_name'] ?? '')));

        return [
            'ids' => $ids,
            'emails' => $email !== '' ? [$email] : [],
            'names' => $name !== '' ? [$name] : [],
        ];
    }

    private function identitiesOverlap(array $left, array $right): bool
    {
        return array_intersect($left['ids'], $right['ids']) !== []
            || array_intersect($left['emails'], $right['emails']) !== []
            || array_intersect($left['names'], $right['names']) !== [];
    }
}
