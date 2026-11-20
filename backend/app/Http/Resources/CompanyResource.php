<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'name' => $this->name,
            'logo_path' => $this->logo_path,
            'logo_url' => $this->logoUrl(),
            'website' => $this->website,
            'email' => $this->email,
            'contact_number' => $this->contact_number,
            'address' => $this->address,
            'short_introduction' => $this->short_introduction,
            'industries' => $this->whenLoaded('industries', fn () => $this->industries->map(fn ($industry) => [
                'id' => $industry->id,
                'name' => $industry->name,
                'slug' => $industry->slug,
            ])->values()->all()),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'jobs_count' => $this->whenCounted('jobs'),
            'jobs' => $this->whenLoaded('jobs', fn () => $this->jobs->map(fn ($job) => [
                'id' => $job->id,
                'job_id' => $job->job_id,
                'title' => $job->title,
                'slug' => $job->slug,
                'status' => $job->status?->value,
                'status_label' => $job->status?->label(),
                'location' => $job->location,
                'job_category' => $job->relationLoaded('category') && $job->category ? [
                    'id' => $job->category->id,
                    'name' => $job->category->name,
                ] : null,
                'employment_type' => $job->relationLoaded('employmentType') && $job->employmentType ? [
                    'id' => $job->employmentType->id,
                    'name' => $job->employmentType->name,
                ] : null,
                'created_at' => $job->created_at?->toIso8601String(),
            ])->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
