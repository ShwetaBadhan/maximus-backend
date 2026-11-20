<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminInterviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'interview_id' => $this->interview_id,
            'batch_id' => $this->batch_id,
            'application_id' => $this->application_id,
            'interview_date' => $this->interview_date?->toDateString(),
            'interview_time' => $this->interview_time,
            'duration_minutes' => $this->duration_minutes,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'type' => $this->type?->value,
            'type_label' => $this->type?->label(),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'interviewer_name' => $this->interviewer_name,
            'interviewer_email' => $this->interviewer_email,
            'interviewer_user_id' => $this->interviewer_user_id,
            'interviewer' => $this->whenLoaded('interviewer', fn () => $this->interviewer?->name),
            'interviewer_ids' => $this->interviewer_ids ?? [],
            'interviewers' => collect($this->interviewerUsers())
                ->map(fn ($user) => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email])
                ->values()
                ->all(),
            'meeting_link' => $this->meeting_link,
            'location' => $this->location,
            'notes' => $this->notes,
            'instructions' => $this->instructions,
            'reminder_sent_at' => $this->reminder_sent_at?->toIso8601String(),
            'created_by' => $this->created_by,
            'creator' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'application' => $this->whenLoaded('application', fn () => $this->application === null ? null : [
                'id' => $this->application->id,
                'application_id' => $this->application->application_id,
                'status' => $this->application->status?->value,
                'job_id' => $this->application->job_id,
                'job_title' => $this->application->relationLoaded('job') ? $this->application->job?->title : null,
                'company_id' => $this->application->relationLoaded('job')
                    ? $this->application->job?->company?->company_id
                    : null,
                'company_name' => $this->application->relationLoaded('job')
                    ? $this->application->job?->company?->name
                    : null,
                'candidate_id' => $this->application->candidate_id,
                'candidate_business_id' => $this->application->relationLoaded('candidate')
                    ? $this->application->candidate?->candidate_id
                    : null,
                'candidate_name' => $this->application->relationLoaded('candidate') ? $this->application->candidate?->user?->name : null,
                'candidate_email' => $this->application->relationLoaded('candidate') ? $this->application->candidate?->user?->email : null,
                'candidate_phone' => $this->application->relationLoaded('candidate') ? $this->application->candidate?->user?->phone : null,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
