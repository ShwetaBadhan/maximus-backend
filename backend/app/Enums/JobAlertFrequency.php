<?php

namespace App\Enums;

enum JobAlertFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
