<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'job_id' => $this->job_id,
            'company_id' => $this->company_id,
            'company' => $this->whenLoaded('company', fn () => $this->company ? [
                'id' => $this->company->id,
                'company_id' => $this->company->company_id,
                'name' => $this->company->name,
                'logo_url' => $this->company->logoUrl(),
                'website' => $this->company->website,
                'short_introduction' => $this->company->short_introduction,
                'industries' => $this->company->relationLoaded('industries')
                    ? $this->company->industries->map(fn ($industry) => [
                        'id' => $industry->id,
                        'name' => $industry->name,
                        'slug' => $industry->slug,
                    ])->values()->all()
                    : [],
            ] : null),
            'title' => $this->title,
            'slug' => $this->slug,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'is_open' => $this->isOpen(),
            'location' => $this->location,
            'city' => $this->city,
            'country' => $this->country,
            'industry' => $this->whenLoaded('industry', fn () => $this->industry ? [
                'id' => $this->industry->id,
                'name' => $this->industry->name,
            ] : null),
            'job_category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ] : null),
            'employment_type' => $this->whenLoaded('employmentType', fn () => $this->employmentType ? [
                'id' => $this->employmentType->id,
                'name' => $this->employmentType->name,
            ] : null),
            'experience_level' => $this->whenLoaded('experienceLevel', fn () => $this->experienceLevel ? [
                'id' => $this->experienceLevel->id,
                'name' => $this->experienceLevel->name,
            ] : null),
            'description_html' => $this->description,
            'responsibilities_html' => $this->responsibilities,
            'requirements_html' => $this->requirements,
            'benefits_html' => $this->benefits,
            'salary_min' => $this->salary_min === null ? null : (float) $this->salary_min,
            'salary_max' => $this->salary_max === null ? null : (float) $this->salary_max,
            'salary_currency' => $this->salary_currency,
            'salary_period' => $this->salary_period->value,
            'salary_negotiable' => $this->salary_negotiable,
            'vacancies_count' => $this->vacancies_count,
            'application_deadline' => $this->application_deadline?->toDateString(),
            'required_skills' => $this->required_skills,
            'work_mode' => $this->work_mode?->value,
            'work_mode_label' => $this->work_mode?->label(),
            'is_featured' => $this->is_featured,
            'featured_until' => $this->featured_until?->toDateString(),
            'published_at' => $this->published_at?->toIso8601String(),
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'views_count' => $this->views_count,
            'applications_count' => $this->whenCounted('applications'),
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'status_history' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn ($history) => [
                'id' => $history->id,
                'from_status' => $history->from_status?->value,
                'to_status' => $history->to_status->value,
                'note' => $history->note,
                'changed_by' => $history->changed_by,
                'changed_by_name' => $history->relationLoaded('changedBy') ? $history->changedBy?->name : null,
                'created_at' => $history->created_at?->toIso8601String(),
            ])),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
