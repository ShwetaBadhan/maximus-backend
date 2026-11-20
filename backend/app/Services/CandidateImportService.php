<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\Candidate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CandidateImportService
{
    public const HEADERS = [
        'name',
        'email',
        'mobile',
        'headline',
        'location',
        'city',
        'country',
        'category',
        'expected_salary',
        'availability',
        'password',
        'account_status',
    ];

    private const REQUIRED = ['name', 'email'];

    public function template(): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, self::HEADERS);
        fputcsv($handle, [
            'Jane Doe',
            'jane@example.com',
            '+971501234567',
            'Senior PHP Developer',
            'Dubai, UAE',
            'Dubai',
            'UAE',
            'Software Engineering',
            '12000',
            'immediately',
            '',
            'active',
        ]);
        rewind($handle);

        $content = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".$content;
    }

    public function preview(UploadedFile $file): array
    {
        $rows = $this->parse($file);
        $existingEmails = User::query()->withTrashed()->pluck('email')
            ->map(fn ($email) => mb_strtolower((string) $email))->all();
        $existingPhones = User::query()->withTrashed()->whereNotNull('phone')->pluck('phone')
            ->map(fn ($phone) => (string) $phone)->all();

        $seenEmails = [];
        $seenPhones = [];
        $result = [];

        foreach ($rows as $index => $row) {
            $errors = [];
            $email = mb_strtolower(trim((string) ($row['email'] ?? '')));
            $mobile = trim((string) ($row['mobile'] ?? ''));

            foreach (self::REQUIRED as $field) {
                if (blank($row[$field] ?? null)) {
                    $errors[] = "The {$field} field is required.";
                }
            }

            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'The email address is invalid.';
            }

            if ($mobile !== '' && ! preg_match('/^[0-9+\-\s()]{7,20}$/', $mobile)) {
                $errors[] = 'The mobile number is invalid.';
            }

            if ($email !== '') {
                if (in_array($email, $existingEmails, true) || isset($seenEmails[$email])) {
                    $errors[] = 'Duplicate email address.';
                }
                $seenEmails[$email] = true;
            }

            if ($mobile !== '') {
                if (in_array($mobile, $existingPhones, true) || isset($seenPhones[$mobile])) {
                    $errors[] = 'Duplicate mobile number.';
                }
                $seenPhones[$mobile] = true;
            }

            $status = $errors === [] ? 'valid' : 'failed';

            $result[] = [
                'row' => $index + 2,
                'status' => $status,
                'errors' => $errors,
                'data' => $row,
            ];
        }

        $token = Str::random(40);
        Cache::put('candidate-import:'.$token, $result, now()->addMinutes(30));

        return [
            'token' => $token,
            'headers' => self::HEADERS,
            'total' => count($result),
            'valid' => count(array_filter($result, fn ($row) => $row['status'] === 'valid')),
            'failed' => count(array_filter($result, fn ($row) => $row['status'] === 'failed')),
            'rows' => array_map(fn ($row) => [
                'row' => $row['row'],
                'status' => $row['status'],
                'errors' => $row['errors'],
                'data' => $row['data'],
            ], $result),
        ];
    }

    public function commit(string $token, array $selectedRows): array
    {
        $preview = Cache::get('candidate-import:'.$token);

        if (! is_array($preview)) {
            return [
                'total' => 0,
                'imported' => 0,
                'skipped' => 0,
                'failed' => 0,
                'errors' => [['row' => 0, 'message' => 'The import session has expired. Please upload the file again.']],
            ];
        }

        $rows = array_values(array_filter(
            $preview,
            fn (array $row) => in_array($row['row'], $selectedRows, true) && $row['status'] === 'valid'
        ));

        $skipped = count($preview) - count($rows);
        $imported = 0;
        $errors = [];

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::transaction(function () use ($chunk, &$imported, &$errors) {
                foreach ($chunk as $row) {
                    $data = $row['data'];
                    $email = mb_strtolower(trim($data['email']));

                    if (User::withTrashed()->where('email', $email)->exists()) {
                        $errors[] = ['row' => $row['row'], 'message' => 'Duplicate email address.'];
                        continue;
                    }

                    try {
                        $user = User::query()->create([
                            'name' => trim($data['name']),
                            'email' => $email,
                            'phone' => blank($data['mobile'] ?? null) ? null : trim($data['mobile']),
                            'password' => Hash::make($data['password'] ?: Str::random(16)),
                            'user_type' => UserType::Candidate,
                            'account_status' => in_array($data['account_status'] ?? 'active', ['active', 'suspended'], true)
                                ? $data['account_status']
                                : 'active',
                            'email_verified_at' => now(),
                        ]);

                        $categoryId = $this->resolveCategory($data['category'] ?? null);

                        Candidate::query()->create([
                            'user_id' => $user->id,
                            'professional_category_id' => $categoryId,
                            'headline' => $data['headline'] ?? null,
                            'location' => $data['location'] ?? null,
                            'city' => $data['city'] ?? null,
                            'country' => $data['country'] ?? null,
                            'expected_salary' => blank($data['expected_salary'] ?? null) ? null : $data['expected_salary'],
                            'availability' => $this->resolveAvailability($data['availability'] ?? null),
                        ]);

                        $imported++;
                    } catch (\Throwable $exception) {
                        $errors[] = ['row' => $row['row'], 'message' => $exception->getMessage()];
                    }
                }
            });
        }

        Cache::forget('candidate-import:'.$token);

        return [
            'total' => count($preview),
            'imported' => $imported,
            'skipped' => $skipped,
            'failed' => count($errors),
            'errors' => $errors,
        ];
    }

    public function export(array $filters = [], array $ids = []): string
    {
        $query = Candidate::query()->with(['user', 'professionalCategory']);

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        if (! empty($filters['search'])) {
            $query->whereHas('user', function ($q) use ($filters) {
                $q->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('email', 'like', '%'.$filters['search'].'%')
                    ->orWhere('phone', 'like', '%'.$filters['search'].'%');
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('professional_category_id', $filters['category_id']);
        }

        $rows = $query->orderBy('id')->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Candidate ID', 'Name', 'Email', 'Mobile', 'Headline', 'Location', 'City', 'Country',
            'Category', 'Expected Salary', 'Availability', 'Profile Completion', 'Archived', 'Created At',
        ]);

        foreach ($rows as $candidate) {
            fputcsv($handle, [
                $candidate->candidate_id,
                $candidate->user?->name,
                $candidate->user?->email,
                $candidate->user?->phone,
                $candidate->headline,
                $candidate->location,
                $candidate->city,
                $candidate->country,
                $candidate->professionalCategory?->name,
                $candidate->expected_salary,
                $candidate->availability?->value,
                $candidate->profile_completion,
                $candidate->archived_at ? 'yes' : 'no',
                $candidate->created_at?->toIso8601String(),
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".$content;
    }

    private function parse(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if (! $handle) {
            return [];
        }

        $headers = fgetcsv($handle);
        $headers = array_map(fn ($header) => mb_strtolower(trim((string) $header)), array_filter($headers ?: []));

        $requiredHeaders = ['name', 'email'];

        foreach ($requiredHeaders as $header) {
            if (! in_array($header, $headers, true)) {
                fclose($handle);
                return [[
                    'name' => null,
                    'email' => null,
                    'errors' => ["The CSV must contain a '{$header}' header."],
                    'status' => 'failed',
                ]];
            }
        }

        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if (count(array_filter($data, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $data = array_pad(array_slice($data, 0, count($headers)), count($headers), null);
            $rows[] = array_combine($headers, $data);
        }

        fclose($handle);

        return $rows;
    }

    private function resolveCategory(?string $name): ?int
    {
        if (blank($name)) {
            return null;
        }

        return \App\Models\JobCategory::query()
            ->where('name', $name)
            ->orWhere('slug', Str::slug($name))
            ->value('id');
    }

    private function resolveAvailability(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $value = strtolower(str_replace(' ', '_', $value));

        return in_array($value, ['immediately', '2_weeks', '1_month', '2_months', '3_months', 'flexible'], true)
            ? $value
            : null;
    }
}
