<?php

namespace App\Support;

use App\Enums\ApplicationStatus;

class ApplicationView
{
    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function steps(): array
    {
        return [
            ['value' => ApplicationStatus::Applied->value, 'label' => 'Applied'],
            ['value' => ApplicationStatus::UnderReview->value, 'label' => 'Under review'],
            ['value' => ApplicationStatus::Shortlisted->value, 'label' => 'Shortlisted'],
            ['value' => ApplicationStatus::Interview->value, 'label' => 'Interview'],
            ['value' => ApplicationStatus::Selected->value, 'label' => 'Selected'],
        ];
    }

    /**
     * @return array{label: string, description: string, badge: string, dot: string}
     */
    public static function meta(string $status): array
    {
        return match ($status) {
            ApplicationStatus::Applied->value => [
                'label' => 'Applied',
                'description' => 'Your application has been submitted.',
                'badge' => 'text-bg-primary',
                'dot' => 'bg-primary',
            ],
            ApplicationStatus::UnderReview->value => [
                'label' => 'Under review',
                'description' => 'The recruiter is reviewing your application.',
                'badge' => 'text-bg-info',
                'dot' => 'bg-info',
            ],
            ApplicationStatus::Shortlisted->value => [
                'label' => 'Shortlisted',
                'description' => 'You have been shortlisted for this role.',
                'badge' => 'text-bg-warning',
                'dot' => 'bg-warning',
            ],
            ApplicationStatus::Interview->value => [
                'label' => 'Interview',
                'description' => 'You have reached the interview stage.',
                'badge' => 'text-bg-warning',
                'dot' => 'bg-warning',
            ],
            ApplicationStatus::Selected->value => [
                'label' => 'Selected',
                'description' => 'Congratulations! You have been selected.',
                'badge' => 'text-bg-success',
                'dot' => 'bg-success',
            ],
            ApplicationStatus::Rejected->value => [
                'label' => 'Not selected',
                'description' => 'The recruiter has closed this application.',
                'badge' => 'text-bg-danger',
                'dot' => 'bg-danger',
            ],
            ApplicationStatus::Withdrawn->value => [
                'label' => 'Withdrawn',
                'description' => 'You withdrew this application.',
                'badge' => 'text-bg-secondary',
                'dot' => 'bg-secondary',
            ],
            default => [
                'label' => $status !== '' ? ucfirst(str_replace('_', ' ', $status)) : 'Unknown',
                'description' => '',
                'badge' => 'text-bg-secondary',
                'dot' => 'bg-secondary',
            ],
        };
    }

    public static function progressState(string $status, int $index): string
    {
        $offTrack = in_array($status, [ApplicationStatus::Rejected->value, ApplicationStatus::Withdrawn->value], true);
        $current = array_search($status, array_column(self::steps(), 'value'), true);

        if ($offTrack) {
            return $index === 0 ? 'complete' : 'muted';
        }

        if ($current === false) {
            return 'upcoming';
        }

        return match (true) {
            $index < $current => 'complete',
            $index === $current => 'current',
            default => 'upcoming',
        };
    }

    public static function interviewBadge(string $status): string
    {
        return match ($status) {
            'scheduled' => 'text-bg-primary',
            'completed' => 'text-bg-success',
            'cancelled' => 'text-bg-danger',
            'rescheduled' => 'text-bg-warning',
            default => 'text-bg-secondary',
        };
    }
}
