<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'email_verified' => $this->hasVerifiedEmail(),
            'user_type' => $this->user_type->value,
            'account_status' => $this->account_status->value,
            'roles' => $this->getRoleNames(),
            'permissions' => $this->getAllPermissions()->pluck('name')->values(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'candidate' => $this->when($this->relationLoaded('candidate'), function () {
                if ($this->candidate === null) {
                    return null;
                }

                return [
                    'id' => $this->candidate->id,
                    'headline' => $this->candidate->headline,
                    'location' => $this->candidate->location,
                    'professional_category_id' => $this->candidate->professional_category_id,
                    'profile_completion' => (float) $this->candidate->profile_completion,
                    'has_cv' => $this->candidate->hasCv(),
                    'archived_at' => $this->candidate->archived_at?->toIso8601String(),
                ];
            }),
        ];
    }
}
