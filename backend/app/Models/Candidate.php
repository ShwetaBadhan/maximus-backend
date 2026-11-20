<?php

namespace App\Models;

use App\Enums\Availability;
use App\Enums\SalaryPeriod;
use App\Models\Concerns\HasUniqueId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Candidate extends Model
{
    use HasFactory, HasUniqueId;

    protected string $uniqueIdColumn = 'candidate_id';
    protected string $uniqueIdEntity = 'candidate';

    protected $fillable = [
        'candidate_id',
        'user_id',
        'professional_category_id',
        'headline',
        'summary',
        'avatar_path',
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
        'cv_path',
        'cv_original_name',
        'cv_mime',
        'cv_size',
        'cv_uploaded_at',
        'profile_completion',
        'archived_at',
        'archived_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'expected_salary' => 'decimal:2',
            'salary_period' => SalaryPeriod::class,
            'availability' => Availability::class,
            'cv_uploaded_at' => 'datetime',
            'profile_completion' => 'decimal:2',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function professionalCategory(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'professional_category_id');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(CandidateEducation::class);
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(CandidateExperience::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'candidate_skills')
            ->withPivot(['proficiency', 'years_experience'])
            ->withTimestamps();
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(CandidateCertification::class);
    }

    public function languages(): HasMany
    {
        return $this->hasMany(CandidateLanguage::class);
    }

    public function notificationSetting(): HasOne
    {
        return $this->hasOne(CandidateNotificationSetting::class);
    }

    public function jobPreferences(): HasOne
    {
        return $this->hasOne(CandidateJobPreference::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'saved_jobs')
            ->withPivot('created_at');
    }

    public function jobAlerts(): HasMany
    {
        return $this->hasMany(JobAlert::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(CandidateNote::class);
    }

    public function totalExperienceYears(): float
    {
        $experiences = $this->relationLoaded('experiences')
            ? $this->experiences
            : $this->experiences()->get();

        $months = 0;

        foreach ($experiences as $experience) {
            $start = $experience->start_date;
            $end = $experience->is_current || $experience->end_date === null
                ? now()
                : $experience->end_date;

            if ($start === null) {
                continue;
            }

            $months += max(0, $start->diffInMonths($end, false));
        }

        return round($months / 12, 1);
    }

    public function avatarUrl(): ?string
    {
        if (blank($this->avatar_path)) {
            return null;
        }

        return asset('storage/'.ltrim($this->avatar_path, '/'));
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function hasCv(): bool
    {
        return filled($this->cv_path);
    }
}
