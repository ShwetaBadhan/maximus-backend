<?php

namespace App\Models;

use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Models\Concerns\HasUniqueId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class Interview extends Model
{
    use HasUniqueId;

    protected string $uniqueIdColumn = 'interview_id';
    protected string $uniqueIdEntity = 'interview';

    protected $fillable = [
        'interview_id',
        'application_id',
        'interview_date',
        'interview_time',
        'duration_minutes',
        'type',
        'interviewer_name',
        'interviewer_email',
        'interviewer_user_id',
        'meeting_link',
        'location',
        'notes',
        'instructions',
        'interviewer_ids',
        'batch_id',
        'starts_at',
        'ends_at',
        'status',
        'reminder_sent_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'interview_date' => 'date',
            'duration_minutes' => 'integer',
            'interviewer_ids' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'type' => InterviewType::class,
            'status' => InterviewStatus::class,
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function interviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interviewer_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function interviewerUsers(): EloquentCollection
    {
        return User::query()
            ->whereIn('id', $this->interviewer_ids ?: [])
            ->get(['id', 'name', 'email']);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->where('status', InterviewStatus::Scheduled->value)
            ->whereDate('interview_date', '>=', today())
            ->orderBy('interview_date')
            ->orderBy('interview_time');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', InterviewStatus::Completed->value);
    }
}
