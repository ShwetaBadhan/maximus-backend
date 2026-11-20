<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return array_merge((new JobSummaryResource($this->resource))->resolve($request), [
            'description_html' => $this->description,
            'responsibilities_html' => $this->responsibilities,
            'requirements_html' => $this->requirements,
            'benefits_html' => $this->benefits,
            'views_count' => $this->views_count,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'apply_state' => $this->when(
                $user !== null && $user->candidate !== null,
                fn () => $this->applyState($user)
            ),
        ]);
    }

    private function applyState($user): array
    {
        $existing = Application::query()
            ->where('job_id', $this->id)
            ->where('candidate_id', $user->candidate->id)
            ->where('status', '!=', ApplicationStatus::Withdrawn->value)
            ->first();

        $reason = match (true) {
            $existing !== null => 'already_applied',
            ! $this->isOpen() => 'job_closed',
            // ! $user->hasVerifiedEmail() => 'email_unverified', // Temporarily disabled
            ! $user->candidate->hasCv() => 'cv_required',
            default => null,
        };

        return [
            'can_apply' => $reason === null,
            'reason' => $reason,
            'existing_application_id' => $existing?->id,
        ];
    }
}
