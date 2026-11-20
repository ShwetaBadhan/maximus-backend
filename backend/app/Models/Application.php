<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Models\Concerns\HasUniqueId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use HasFactory, HasUniqueId, SoftDeletes;

    protected string $uniqueIdColumn = 'application_id';
    protected string $uniqueIdEntity = 'application';

    protected $fillable = [
        'application_id',
        'job_id',
        'candidate_id',
        'cv_snapshot_path',
        'cv_original_name',
        'cover_letter',
        'additional_information',
        'status',
        'status_updated_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'status_updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class);
    }

    public function latestInterview()
    {
        return $this->hasOne(Interview::class)->latestOfMany('interview_date');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', ApplicationStatus::Withdrawn->value);
    }

    public function scopeForStatus(Builder $query, ApplicationStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    public function canTransitionTo(ApplicationStatus $status): bool
    {
        return $this->status->canTransitionTo($status);
    }
}
