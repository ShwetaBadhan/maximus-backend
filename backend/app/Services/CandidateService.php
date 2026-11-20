<?php

namespace App\Services;

use App\Enums\UserType;
use App\Models\Candidate;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CandidateService
{
    private const PROFILE_FIELDS = [
        'professional_category_id',
        'headline',
        'summary',
        'date_of_birth',
        'gender',
        'address_line',
        'city',
        'region',
        'country',
        'location',
        'expected_salary',
        'salary_currency',
        'salary_period',
        'availability',
        'archived_at',
    ];

    public function __construct(private readonly ProfileCompletionService $profileCompletion)
    {
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Candidate::query()
            ->with([
                'user',
                'professionalCategory',
                'skills',
                'experiences',
                'educations',
                'languages',
                'certifications',
                'jobPreferences',
            ])
            ->withCount(['applications', 'notes']);

        $this->applyFilters($query, $filters);

        $sort = $filters['sort'] ?? 'latest';
        $direction = strtolower($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        match ($sort) {
            'name' => $query->join('users', 'users.id', '=', 'candidates.user_id')
                ->orderBy('users.name', $direction)
                ->select('candidates.*'),
            'completion' => $query->orderBy('profile_completion', $direction),
            'experience' => $query->orderByDesc('candidates.created_at'),
            default => $query->orderBy('candidates.created_at', $direction),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    public function create(array $data): Candidate
    {
        return DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'] ?? Str::random(16),
                'user_type' => UserType::Candidate,
                'account_status' => $data['account_status'] ?? 'active',
                'email_verified_at' => now(),
            ]);

            $candidate = Candidate::query()->create([
                ...Arr::only($data, self::PROFILE_FIELDS),
                'user_id' => $user->id,
                'cv_path' => null,
            ]);

            $this->syncRelations($candidate, $data);
            $this->profileCompletion->refresh($candidate);

            return $candidate->refresh()->load($this->detailRelations());
        });
    }

    public function update(Candidate $candidate, array $data): Candidate
    {
        return DB::transaction(function () use ($candidate, $data) {
            $user = $candidate->user;

            $userData = Arr::only($data, ['name', 'email', 'phone', 'account_status']);

            if (filled($data['password'] ?? null)) {
                $userData['password'] = $data['password'];
            }

            $user->update($userData);

            $candidate->update(Arr::only($data, self::PROFILE_FIELDS));
            $candidate->refresh();
            $this->syncRelations($candidate, $data);
            $this->profileCompletion->refresh($candidate);

            return $candidate->refresh()->load($this->detailRelations());
        });
    }

    public function delete(Candidate $candidate): void
    {
        DB::transaction(function () use ($candidate) {
            $this->deleteStoredFiles($candidate);
            $candidate->user()->forceDelete();
        });
    }

    public function archive(Candidate $candidate, ?int $adminId = null): Candidate
    {
        $candidate->forceFill([
            'archived_at' => now(),
            'archived_by' => $adminId ?? auth()->id(),
        ])->save();

        return $candidate->refresh();
    }

    public function restore(Candidate $candidate): Candidate
    {
        $candidate->forceFill([
            'archived_at' => null,
            'archived_by' => null,
        ])->save();

        return $candidate->refresh();
    }

    public function storeCv(Candidate $candidate, UploadedFile $file): Candidate
    {
        $disk = Storage::disk(config('maximus.cv.disk'));

        if (filled($candidate->cv_path) && $disk->exists($candidate->cv_path)) {
            $disk->delete($candidate->cv_path);
        }

        $path = $file->store('cvs/'.$candidate->id, config('maximus.cv.disk'));

        $candidate->forceFill([
            'cv_path' => $path,
            'cv_original_name' => $file->getClientOriginalName(),
            'cv_mime' => $file->getClientMimeType(),
            'cv_size' => $file->getSize(),
            'cv_uploaded_at' => now(),
        ])->save();

        $this->profileCompletion->refresh($candidate);

        return $candidate->refresh();
    }

    public function deleteCv(Candidate $candidate): Candidate
    {
        $disk = Storage::disk(config('maximus.cv.disk'));

        if (filled($candidate->cv_path) && $disk->exists($candidate->cv_path)) {
            $disk->delete($candidate->cv_path);
        }

        $candidate->forceFill([
            'cv_path' => null,
            'cv_original_name' => null,
            'cv_mime' => null,
            'cv_size' => null,
            'cv_uploaded_at' => null,
        ])->save();

        $this->profileCompletion->refresh($candidate);

        return $candidate->refresh();
    }

    public function storeAvatar(Candidate $candidate, UploadedFile $file): Candidate
    {
        if (filled($candidate->avatar_path) && Storage::disk('public')->exists($candidate->avatar_path)) {
            Storage::disk('public')->delete($candidate->avatar_path);
        }

        $path = $file->store('avatars/'.$candidate->id, 'public');

        $candidate->forceFill(['avatar_path' => $path])->save();

        return $candidate->refresh();
    }

    /**
     * @return array<int, string>
     */
    public function detailRelations(): array
    {
        return [
            'user',
            'professionalCategory',
            'educations',
            'experiences.employmentType',
            'skills',
            'certifications',
            'languages',
            'jobPreferences',
            'notificationSetting',
            'notes.admin',
            'applications.job',
            'applications.interviews',
        ];
    }

    private function applyFilters($query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->whereHas('user', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhere('headline', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if (filled($filters['category_id'] ?? null)) {
            $query->where('professional_category_id', $filters['category_id']);
        }

        if (filled($filters['location'] ?? null)) {
            $query->where('location', 'like', '%'.$filters['location'].'%');
        }

        if (filled($filters['availability'] ?? null)) {
            $query->where('availability', $filters['availability']);
        }

        if (filled($filters['profile_status'] ?? null)) {
            match ($filters['profile_status']) {
                'complete' => $query->where('profile_completion', '>=', 100),
                'incomplete' => $query->where('profile_completion', '<', 100),
                'cv' => $query->whereNotNull('cv_path'),
                'no_cv' => $query->whereNull('cv_path'),
                default => null,
            };
        }

        if (($filters['archived'] ?? 'active') === 'archived') {
            $query->archived();
        } elseif (($filters['archived'] ?? 'active') === 'all') {
            // no filter
        } else {
            $query->notArchived();
        }
    }

    private function syncRelations(Candidate $candidate, array $data): void
    {
        if (array_key_exists('educations', $data)) {
            $candidate->educations()->delete();

            foreach (array_values($data['educations'] ?? []) as $education) {
                if (blank($education['institution'] ?? null) || blank($education['qualification'] ?? null)) {
                    continue;
                }

                $candidate->educations()->create([
                    'institution' => $education['institution'],
                    'qualification' => $education['qualification'],
                    'field_of_study' => $education['field_of_study'] ?? null,
                    'start_date' => $education['start_date'] ?? null,
                    'end_date' => $education['end_date'] ?? null,
                    'is_current' => (bool) ($education['is_current'] ?? false),
                    'grade' => $education['grade'] ?? null,
                    'description' => $education['description'] ?? null,
                ]);
            }
        }

        if (array_key_exists('experiences', $data)) {
            $candidate->experiences()->delete();

            foreach (array_values($data['experiences'] ?? []) as $experience) {
                if (blank($experience['company_name'] ?? null) || blank($experience['job_title'] ?? null) || blank($experience['start_date'] ?? null)) {
                    continue;
                }

                $candidate->experiences()->create([
                    'company_name' => $experience['company_name'],
                    'job_title' => $experience['job_title'],
                    'employment_type_id' => $experience['employment_type_id'] ?? null,
                    'location' => $experience['location'] ?? null,
                    'start_date' => $experience['start_date'],
                    'end_date' => $experience['end_date'] ?? null,
                    'is_current' => (bool) ($experience['is_current'] ?? false),
                    'description' => $experience['description'] ?? null,
                ]);
            }
        }

        if (array_key_exists('skills', $data)) {
            $sync = [];

            foreach (array_values($data['skills'] ?? []) as $skill) {
                if (is_string($skill) || is_numeric($skill)) {
                    $skillId = is_numeric($skill)
                        ? (int) $skill
                        : Skill::query()->firstOrCreate(
                            ['slug' => Str::slug((string) $skill)],
                            ['name' => (string) $skill, 'is_active' => true]
                        )->id;

                    if ($skillId > 0) {
                        $sync[$skillId] = ['proficiency' => 'intermediate', 'years_experience' => null];
                    }

                    continue;
                }

                if (! is_array($skill) || blank($skill['name'] ?? $skill['id'] ?? null)) {
                    continue;
                }

                $skillId = filled($skill['id'] ?? null)
                    ? (int) $skill['id']
                    : Skill::query()->firstOrCreate(
                        ['slug' => Str::slug((string) $skill['name'])],
                        ['name' => (string) $skill['name'], 'is_active' => true]
                    )->id;

                $sync[$skillId] = [
                    'proficiency' => $skill['proficiency'] ?? 'intermediate',
                    'years_experience' => $skill['years_experience'] ?? null,
                ];
            }

            $candidate->skills()->sync($sync);
        }

        if (array_key_exists('certifications', $data)) {
            $candidate->certifications()->delete();

            foreach (array_values($data['certifications'] ?? []) as $certification) {
                if (blank($certification['name'] ?? null)) {
                    continue;
                }

                $candidate->certifications()->create([
                    'name' => $certification['name'],
                    'issuing_organization' => $certification['issuing_organization'] ?? null,
                    'issue_date' => $certification['issue_date'] ?? null,
                    'expiry_date' => $certification['expiry_date'] ?? null,
                    'credential_id' => $certification['credential_id'] ?? null,
                    'credential_url' => $certification['credential_url'] ?? null,
                ]);
            }
        }

        if (array_key_exists('languages', $data)) {
            $candidate->languages()->delete();

            foreach (array_values($data['languages'] ?? []) as $language) {
                if (blank($language['language'] ?? null)) {
                    continue;
                }

                $candidate->languages()->create([
                    'language' => $language['language'],
                    'proficiency' => $language['proficiency'] ?? 'professional',
                ]);
            }
        }

        if (array_key_exists('preferences', $data) && is_array($data['preferences'])) {
            $candidate->jobPreferences()->updateOrCreate(
                ['candidate_id' => $candidate->id],
                [
                    'job_category_id' => $data['preferences']['job_category_id'] ?? null,
                    'employment_type_id' => $data['preferences']['employment_type_id'] ?? null,
                    'preferred_location' => $data['preferences']['preferred_location'] ?? null,
                    'preferred_locations' => $data['preferences']['preferred_locations'] ?? null,
                    'preferred_job_category_ids' => $data['preferences']['preferred_job_category_ids'] ?? null,
                    'preferred_employment_type_ids' => $data['preferences']['preferred_employment_type_ids'] ?? null,
                    'minimum_salary' => $data['preferences']['minimum_salary'] ?? null,
                    'salary_currency' => $data['preferences']['salary_currency'] ?? 'USD',
                    'salary_period' => $data['preferences']['salary_period'] ?? 'year',
                    'is_open_to_relocate' => (bool) ($data['preferences']['is_open_to_relocate'] ?? false),
                    'availability' => $data['preferences']['availability'] ?? null,
                ]
            );
        }
    }

    private function deleteStoredFiles(Candidate $candidate): void
    {
        if (filled($candidate->cv_path)) {
            Storage::disk(config('maximus.cv.disk'))->delete($candidate->cv_path);
        }

        if (filled($candidate->avatar_path)) {
            Storage::disk('public')->delete($candidate->avatar_path);
        }
    }
}
