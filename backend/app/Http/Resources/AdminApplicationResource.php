<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'application_id' => $this->application_id,
            'job_id' => $this->job_id,
            'candidate_id' => $this->candidate_id,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_updated_at' => $this->status_updated_at?->toIso8601String(),
            'cover_letter' => $this->cover_letter,
            'additional_information' => $this->additional_information,
            'cv_original_name' => $this->cv_original_name,
            'has_cv_snapshot' => filled($this->cv_snapshot_path),
            'reviewed_by' => $this->reviewed_by,
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer?->name),
            'job' => $this->whenLoaded('job', fn () => $this->job === null ? null : [
                'id' => $this->job->id,
                'job_id' => $this->job->job_id,
                'company_id' => $this->job->company_id,
                'company' => $this->job->relationLoaded('company') && $this->job->company
                    ? [
                        'id' => $this->job->company->id,
                        'company_id' => $this->job->company->company_id,
                        'name' => $this->job->company->name,
                        'logo_url' => $this->job->company->logoUrl(),
                    ]
                    : null,
                'title' => $this->job->title,
                'slug' => $this->job->slug,
                'location' => $this->job->location,
                'work_mode' => $this->job->work_mode?->value,
                'status' => $this->job->status?->value,
                'employment_type' => $this->job->relationLoaded('employmentType') ? $this->job->employmentType?->name : null,
            ]),
            'candidate' => $this->whenLoaded('candidate', fn () => $this->candidate === null ? null : [
                'id' => $this->candidate->id,
                'candidate_id' => $this->candidate->candidate_id,
                'name' => $this->candidate->user?->name,
                'email' => $this->candidate->user?->email,
                'phone' => $this->candidate->user?->phone,
                'headline' => $this->candidate->headline,
                'location' => $this->candidate->location,
                'avatar_url' => $this->candidate->avatarUrl(),
                'profile_completion' => (float) $this->candidate->profile_completion,
                'has_cv' => $this->candidate->hasCv(),
                'professional_category' => $this->candidate->relationLoaded('professionalCategory')
                    ? $this->candidate->professionalCategory?->name
                    : null,
                'skills' => $this->candidate->relationLoaded('skills')
                    ? $this->candidate->skills->map(fn ($skill) => [
                        'id' => $skill->id,
                        'name' => $skill->name,
                        'proficiency' => $skill->pivot?->proficiency,
                    ])
                    : null,
                'educations' => $this->candidate->relationLoaded('educations')
                    ? $this->candidate->educations->map(fn ($education) => [
                        'id' => $education->id,
                        'institution' => $education->institution,
                        'qualification' => $education->qualification,
                        'field_of_study' => $education->field_of_study,
                        'start_date' => $education->start_date?->toDateString(),
                        'end_date' => $education->end_date?->toDateString(),
                    ])
                    : null,
                'experiences' => $this->candidate->relationLoaded('experiences')
                    ? $this->candidate->experiences->map(fn ($experience) => [
                        'id' => $experience->id,
                        'company_name' => $experience->company_name,
                        'job_title' => $experience->job_title,
                        'start_date' => $experience->start_date?->toDateString(),
                        'end_date' => $experience->end_date?->toDateString(),
                        'is_current' => $experience->is_current,
                        'description' => $experience->description,
                    ])
                    : null,
                'certifications' => $this->candidate->relationLoaded('certifications')
                    ? $this->candidate->certifications->map(fn ($certification) => [
                        'id' => $certification->id,
                        'name' => $certification->name,
                        'issuing_organization' => $certification->issuing_organization,
                    ])
                    : null,
                'languages' => $this->candidate->relationLoaded('languages')
                    ? $this->candidate->languages->map(fn ($language) => [
                        'id' => $language->id,
                        'language' => $language->language,
                        'proficiency' => $language->proficiency,
                    ])
                    : null,
            ]),
            'latest_interview' => $this->whenLoaded('latestInterview', fn () => $this->latestInterview === null ? null : [
                'id' => $this->latestInterview->id,
                'interview_date' => $this->latestInterview->interview_date?->toDateString(),
                'interview_time' => $this->latestInterview->interview_time,
                'type' => $this->latestInterview->type?->value,
                'status' => $this->latestInterview->status?->value,
            ]),
            'notes' => $this->whenLoaded('notes', fn () => $this->notes->map(fn ($note) => [
                'id' => $note->id,
                'note' => $note->note,
                'admin' => $note->relationLoaded('admin') ? $note->admin?->name : null,
                'created_at' => $note->created_at?->toIso8601String(),
            ])),
            'histories' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($history) => [
                'id' => $history->id,
                'from_status' => $history->from_status?->value,
                'to_status' => $history->to_status?->value,
                'note' => $history->note,
                'changed_by' => $history->relationLoaded('changedBy') ? $history->changedBy?->name : null,
                'created_at' => $history->created_at?->toIso8601String(),
            ])),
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
            'notes_count' => $this->whenCounted('notes'),
            'interviews_count' => $this->whenCounted('interviews'),
            'allowed_transitions' => $this->when($this->status !== null, fn () => collect($this->status?->allowedTransitions() ?? [])
                ->map(fn ($status) => ['value' => $status->value, 'label' => $status->label()])
                ->values()
                ->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
