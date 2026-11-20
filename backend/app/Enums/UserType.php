<?php

namespace App\Enums;

enum UserType: string
{
    case Candidate = 'candidate';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Candidate => 'Candidate',
            self::Admin => 'Administrator',
        };
    }
}
