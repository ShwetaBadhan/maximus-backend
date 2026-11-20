<?php

namespace App\Models;

use App\Enums\JobStatus;
use App\Enums\SalaryPeriod;
use App\Enums\WorkMode;
use App\Models\Concerns\HasUniqueId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use HasFactory, HasUniqueId, SoftDeletes;

    protected string $uniqueIdColumn = 'job_id';
    protected string $uniqueIdEntity = 'job';

    protected $fillable = [
        'job_id',
        'company_id',
        'title',
        'slug',
        'industry_id',
        'job_category_id',
        'experience_level_id',
        'employment_type_id',
        'location',
        'city',
        'country',
        'description',
        'responsibilities',
        'requirements',
        'benefits',
        'salary_min',
        'salary_max',
        'salary_currency',
        'salary_period',
        'salary_negotiable',
        'vacancies_count',
        'application_deadline',
        'required_skills',
        'work_mode',
        'status',
        'is_featured',
        'featured_until',
        'published_at',
        'scheduled_at',
        'closed_at',
        'meta_title',
        'meta_description',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'work_mode' => WorkMode::class,
            'salary_period' => SalaryPeriod::class,
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'salary_negotiable' => 'boolean',
            'vacancies_count' => 'integer',
            'is_featured' => 'boolean',
            'application_deadline' => 'date',
            'featured_until' => 'date',
            'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'closed_at' => 'datetime',
            'views_count' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    public function experienceLevel(): BelongsTo
    {
        return $this->belongsTo(ExperienceLevel::class);
    }

    public function employmentType(): BelongsTo
    {
        return $this->belongsTo(EmploymentType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(JobStatusHistory::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedByCandidates(): HasMany
    {
        return $this->hasMany(SavedJob::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', JobStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(function (Builder $q) {
                $q->whereNull('application_deadline')
                    ->orWhereDate('application_deadline', '>=', now()->toDateString());
            });
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true)
            ->where(function (Builder $q) {
                $q->whereNull('featured_until')
                    ->orWhereDate('featured_until', '>=', now()->toDateString());
            });
    }

    public function isOpen(): bool
    {
        return $this->status === JobStatus::Published
            && $this->published_at !== null
            && $this->published_at->isPast()
            && ($this->application_deadline === null || $this->application_deadline->isToday() || $this->application_deadline->isFuture());
    }
}
