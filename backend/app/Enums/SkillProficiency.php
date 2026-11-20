<?php

namespace App\Enums;

enum SkillProficiency: string
{
    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';
    case Expert = 'expert';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
