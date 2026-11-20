<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Applied = 'applied';
    case UnderReview = 'under_review';
    case Shortlisted = 'shortlisted';
    case Interview = 'interview';
    case Selected = 'selected';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Applied => 'Applied',
            self::UnderReview => 'Under Review',
            self::Shortlisted => 'Shortlisted',
            self::Interview => 'Interview',
            self::Selected => 'Selected',
            self::Rejected => 'Rejected',
            self::Withdrawn => 'Withdrawn',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Applied => [self::UnderReview, self::Rejected, self::Withdrawn],
            self::UnderReview => [self::Shortlisted, self::Rejected, self::Withdrawn],
            self::Shortlisted => [self::Interview, self::Selected, self::Rejected, self::Withdrawn],
            self::Interview => [self::Selected, self::Rejected, self::Withdrawn],
            self::Selected => [],
            self::Rejected => [],
            self::Withdrawn => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
