<?php

namespace App\Enums;

enum LanguageProficiency: string
{
    case Basic = 'basic';
    case Conversational = 'conversational';
    case Professional = 'professional';
    case Fluent = 'fluent';
    case Native = 'native';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
