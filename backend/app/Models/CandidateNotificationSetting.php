<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateNotificationSetting extends Model
{
    protected $table = 'candidate_notification_settings';
    protected $fillable = [
        'candidate_id',
        'application_updates',
        'interview_updates',
        'job_alerts',
        'marketing',
    ];

    protected function casts(): array
    {
        return [
            'application_updates' => 'boolean',
            'interview_updates' => 'boolean',
            'job_alerts' => 'boolean',
            'marketing' => 'boolean',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
