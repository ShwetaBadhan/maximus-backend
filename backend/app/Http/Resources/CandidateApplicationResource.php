<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CandidateApplicationResource extends JsonResource
{
    private const WITHDRAWABLE = [
        ApplicationStatus::Applied,
        ApplicationStatus::UnderReview,
        ApplicationStatus::Shortlisted,
        ApplicationStatus::Interview,
    ];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'application_id' => $this->application_id,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_updated_at' => $this->status_updated_at?->toIso8601String(),
            'cover_letter' => $this->when($request->routeIs('candidate.applications.show'), $this->cover_letter),
            'additional_information' => $this->when($request->routeIs('candidate.applications.show'), $this->additional_information),
            'cv_original_name' => $this->cv_original_name,
            'has_cv_snapshot' => filled($this->cv_snapshot_path),
            'can_withdraw' => $this->canWithdraw(),
            'job' => $this->whenLoaded('job', fn () => $this->job === null ? null : [
                'id' => $this->job->id,
                'title' => $this->job->title,
                'slug' => $this->job->slug,
                'location' => $this->job->location,
                'city' => $this->job->city,
                'country' => $this->job->country,
                'is_open' => $this->job->isOpen(),
                'application_deadline' => $this->job->application_deadline?->toDateString(),
                'salary_min' => $this->job->salary_min === null ? null : (float) $this->job->salary_min,
                'salary_max' => $this->job->salary_max === null ? null : (float) $this->job->salary_max,
                'salary_currency' => $this->job->salary_currency,
                'salary_period' => $this->job->salary_period?->value,
                'salary_negotiable' => (bool) $this->job->salary_negotiable,
                'employment_type' => $this->job->relationLoaded('employmentType') ? $this->job->employmentType?->name : null,
                'job_category' => $this->job->relationLoaded('category') ? $this->job->category?->name : null,
                'experience_level' => $this->job->relationLoaded('experienceLevel') ? $this->job->experienceLevel?->name : null,
            ]),
            'latest_interview' => $this->whenLoaded('latestInterview', fn () => $this->latestInterview === null ? null : [
                'id' => $this->latestInterview->id,
                'interview_date' => $this->latestInterview->interview_date?->toDateString(),
                'interview_time' => $this->latestInterview->interview_time,
                'duration_minutes' => $this->latestInterview->duration_minutes,
                'type' => $this->latestInterview->type?->value,
                'type_label' => $this->latestInterview->type?->label(),
                'status' => $this->latestInterview->status?->value,
                'status_label' => $this->latestInterview->status?->label(),
                'interviewer_name' => $this->latestInterview->interviewer_name,
                'meeting_link' => $this->latestInterview->meeting_link,
                'location' => $this->latestInterview->location,
            ]),
            'interviews' => $this->whenLoaded('interviews', fn () => $this->interviews->map(fn ($interview) => [
                'id' => $interview->id,
                'interview_date' => $interview->interview_date?->toDateString(),
                'interview_time' => $interview->interview_time,
                'duration_minutes' => $interview->duration_minutes,
                'type' => $interview->type?->value,
                'type_label' => $interview->type?->label(),
                'status' => $interview->status?->value,
                'status_label' => $interview->status?->label(),
                'interviewer_name' => $interview->interviewer_name,
                'meeting_link' => $interview->meeting_link,
                'location' => $interview->location,
            ])),
            'histories' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($history) => [
                'id' => $history->id,
                'from_status' => $history->from_status?->value,
                'to_status' => $history->to_status?->value,
                'created_at' => $history->created_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    private function canWithdraw(): bool
    {
        return $this->status !== null && in_array($this->status, self::WITHDRAWABLE, true);
    }
}
