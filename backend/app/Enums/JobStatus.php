<?php

namespace App\Enums;

enum JobStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Closed = 'closed';
    case Archived = 'archived';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isPublic(): bool
    {
        return $this === self::Published;
    }
}
