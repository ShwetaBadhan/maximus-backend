<?php

namespace App\Models;

use App\Enums\JobAlertFrequency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobAlert extends Model
{
    protected $fillable = [
        'candidate_id',
        'keyword',
        'location',
        'job_category_id',
        'employment_type_id',
        'frequency',
        'is_active',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'frequency' => JobAlertFrequency::class,
            'is_active' => 'boolean',
            'last_notified_at' => 'datetime',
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
