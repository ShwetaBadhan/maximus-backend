<?php

namespace App\Models;

use App\Enums\Availability;
use App\Enums\SalaryPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateJobPreference extends Model
{
    protected $table = 'candidate_job_preferences';
    protected $fillable = [
        'candidate_id',
        'job_category_id',
        'employment_type_id',
        'preferred_location',
        'preferred_locations',
        'preferred_job_category_ids',
        'preferred_employment_type_ids',
        'minimum_salary',
        'salary_currency',
        'salary_period',
        'is_open_to_relocate',
        'availability',
    ];

    protected function casts(): array
    {
        return [
            'minimum_salary' => 'decimal:2',
            'preferred_locations' => 'array',
            'preferred_job_category_ids' => 'array',
            'preferred_employment_type_ids' => 'array',
            'salary_period' => SalaryPeriod::class,
            'is_open_to_relocate' => 'boolean',
            'availability' => Availability::class,
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function jobCategory(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class);
    }

    public function employmentType(): BelongsTo
    {
        return $this->belongsTo(EmploymentType::class);
    }
}
