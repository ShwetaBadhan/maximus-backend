<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminCandidateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->user?->name,
            'email' => $this->user?->email,
            'phone' => $this->user?->phone,
            'account_status' => $this->user?->account_status?->value,
            'headline' => $this->headline,
            'summary' => $this->summary,
            'avatar_path' => $this->avatar_path,
            'avatar_url' => $this->avatarUrl(),
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'gender' => $this->gender,
            'address_line' => $this->address_line,
            'city' => $this->city,
            'region' => $this->region,
            'country' => $this->country,
            'location' => $this->location,
            'professional_category_id' => $this->professional_category_id,
            'professional_category' => $this->whenLoaded('professionalCategory', fn () => [
                'id' => $this->professionalCategory?->id,
                'name' => $this->professionalCategory?->name,
            ]),
            'expected_salary' => $this->expected_salary !== null ? (float) $this->expected_salary : null,
            'salary_currency' => $this->salary_currency,
            'salary_period' => $this->salary_period?->value,
            'availability' => $this->availability?->value,
            'profile_completion' => (float) $this->profile_completion,
            'experience_years' => $this->relationLoaded('experiences') ? $this->totalExperienceYears() : null,
            'has_cv' => $this->hasCv(),
            'cv_original_name' => $this->cv_original_name,
            'cv_size' => $this->cv_size,
            'cv_uploaded_at' => $this->cv_uploaded_at?->toIso8601String(),
            'archived_at' => $this->archived_at?->toIso8601String(),
            'applications_count' => $this->whenCounted('applications'),
            'notes_count' => $this->whenCounted('notes'),
            'skills' => $this->whenLoaded('skills', fn () => $this->skills->map(fn ($skill) => [
                'id' => $skill->id,
                'name' => $skill->name,
                'proficiency' => $skill->pivot?->proficiency,
                'years_experience' => $skill->pivot?->years_experience,
            ])),
            'educations' => $this->whenLoaded('educations', fn () => $this->educations->map(fn ($education) => [
                'id' => $education->id,
                'institution' => $education->institution,
                'qualification' => $education->qualification,
                'field_of_study' => $education->field_of_study,
                'start_date' => $education->start_date?->toDateString(),
                'end_date' => $education->end_date?->toDateString(),
                'is_current' => $education->is_current,
                'grade' => $education->grade,
                'description' => $education->description,
            ])),
            'experiences' => $this->whenLoaded('experiences', fn () => $this->experiences->map(fn ($experience) => [
                'id' => $experience->id,
                'company_name' => $experience->company_name,
                'job_title' => $experience->job_title,
                'employment_type_id' => $experience->employment_type_id,
                'employment_type' => $experience->relationLoaded('employmentType') ? $experience->employmentType?->name : null,
                'location' => $experience->location,
                'start_date' => $experience->start_date?->toDateString(),
                'end_date' => $experience->end_date?->toDateString(),
                'is_current' => $experience->is_current,
                'description' => $experience->description,
            ])),
            'certifications' => $this->whenLoaded('certifications', fn () => $this->certifications->map(fn ($certification) => [
                'id' => $certification->id,
                'name' => $certification->name,
                'issuing_organization' => $certification->issuing_organization,
                'issue_date' => $certification->issue_date?->toDateString(),
                'expiry_date' => $certification->expiry_date?->toDateString(),
                'credential_id' => $certification->credential_id,
                'credential_url' => $certification->credential_url,
            ])),
            'languages' => $this->whenLoaded('languages', fn () => $this->languages->map(fn ($language) => [
                'id' => $language->id,
                'language' => $language->language,
                'proficiency' => $language->proficiency,
            ])),
            'job_preferences' => $this->whenLoaded('jobPreferences', fn () => $this->jobPreferences === null ? null : [
                'job_category_id' => $this->jobPreferences->job_category_id,
                'employment_type_id' => $this->jobPreferences->employment_type_id,
                'preferred_location' => $this->jobPreferences->preferred_location,
                'preferred_locations' => $this->jobPreferences->preferred_locations,
                'preferred_job_category_ids' => $this->jobPreferences->preferred_job_category_ids,
                'preferred_employment_type_ids' => $this->jobPreferences->preferred_employment_type_ids,
                'minimum_salary' => $this->jobPreferences->minimum_salary !== null ? (float) $this->jobPreferences->minimum_salary : null,
                'salary_currency' => $this->jobPreferences->salary_currency,
                'salary_period' => $this->jobPreferences->salary_period?->value,
                'is_open_to_relocate' => $this->jobPreferences->is_open_to_relocate,
                'availability' => $this->jobPreferences->availability?->value,
            ]),
            'notification_setting' => $this->whenLoaded('notificationSetting', fn () => $this->notificationSetting),
            'notes' => $this->whenLoaded('notes', fn () => $this->notes->map(fn ($note) => [
                'id' => $note->id,
                'note' => $note->note,
                'admin' => $note->relationLoaded('admin') ? $note->admin?->name : null,
                'created_at' => $note->created_at?->toIso8601String(),
            ])),
            'applications' => $this->whenLoaded('applications', fn () => $this->applications->map(fn ($application) => [
                'id' => $application->id,
                'job_id' => $application->job_id,
                'job_title' => $application->relationLoaded('job') ? $application->job?->title : null,
                'status' => $application->status?->value,
                'created_at' => $application->created_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
