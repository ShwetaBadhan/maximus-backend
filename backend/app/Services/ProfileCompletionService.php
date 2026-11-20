<?php

namespace App\Services;

use App\Models\Candidate;

class ProfileCompletionService
{
    private const WEIGHTS = [
        'personal' => 20,
        'education' => 15,
        'experience' => 20,
        'skills' => 15,
        'certifications' => 10,
        'languages' => 5,
        'cv' => 10,
        'preferences' => 5,
    ];

    public function calculate(Candidate $candidate): float
    {
        $candidate->loadMissing([
            'user',
            'educations',
            'experiences',
            'skills',
            'certifications',
            'languages',
            'jobPreferences',
        ]);

        $score = 0;

        $personalFields = [
            $candidate->user?->name,
            $candidate->user?->email,
            $candidate->user?->phone,
            $candidate->headline,
            $candidate->location,
            $candidate->summary,
        ];

        $personalFilled = count(array_filter($personalFields, fn ($value) => filled($value)));
        $score += self::WEIGHTS['personal'] * ($personalFilled / count($personalFields));

        $score += $candidate->educations->isNotEmpty() ? self::WEIGHTS['education'] : 0;
        $score += $candidate->experiences->isNotEmpty() ? self::WEIGHTS['experience'] : 0;
        $score += $candidate->skills->isNotEmpty() ? self::WEIGHTS['skills'] : 0;
        $score += $candidate->certifications->isNotEmpty() ? self::WEIGHTS['certifications'] : 0;
        $score += $candidate->languages->isNotEmpty() ? self::WEIGHTS['languages'] : 0;

        if ($candidate->hasCv()) {
            $score += self::WEIGHTS['cv'];
        }

        $preferences = $candidate->jobPreferences;

        if ($preferences !== null && (
            filled($preferences->job_category_id)
            || filled($preferences->employment_type_id)
            || filled($preferences->preferred_location)
            || filled($preferences->preferred_locations)
        )) {
            $score += self::WEIGHTS['preferences'];
        }

        return round(min(100, $score), 2);
    }

    public function refresh(Candidate $candidate): float
    {
        $completion = $this->calculate($candidate);

        $candidate->forceFill(['profile_completion' => $completion])->save();

        return $completion;
    }
}
