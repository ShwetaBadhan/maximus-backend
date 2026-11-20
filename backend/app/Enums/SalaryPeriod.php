<?php

namespace App\Enums;

enum SalaryPeriod: string
{
    case Year = 'year';
    case Month = 'month';
    case Hour = 'hour';

    public function label(): string
    {
        return match ($this) {
            self::Year => 'Per year',
            self::Month => 'Per month',
            self::Hour => 'Per hour',
        };
    }
}
