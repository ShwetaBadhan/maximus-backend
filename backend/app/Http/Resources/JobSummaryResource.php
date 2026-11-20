<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobSummaryResource extends JsonResource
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
            'salary_min' => $this->salary_min === null ? null : (float) $this->salary_min,
            'salary_max' => $this->salary_max === null ? null : (float) $this->salary_max,
            'salary_currency' => $this->salary_currency,
            'salary_period' => $this->salary_period->value,
            'salary_negotiable' => $this->salary_negotiable,
            'vacancies_count' => $this->vacancies_count,
            'is_featured' => $this->is_featured,
            'work_mode' => $this->work_mode?->value,
            'work_mode_label' => $this->work_mode?->label(),
            'required_skills' => $this->required_skills,
            'is_open' => $this->isOpen(),
            'application_deadline' => $this->application_deadline?->toDateString(),
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
