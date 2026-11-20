<?php

namespace App\Enums;

enum Availability: string
{
    case Immediately = 'immediately';
    case TwoWeeks = '2_weeks';
    case OneMonth = '1_month';
    case TwoMonths = '2_months';
    case ThreeMonths = '3_months';
    case Flexible = 'flexible';

    public function label(): string
    {
        return match ($this) {
            self::Immediately => 'Immediately',
            self::TwoWeeks => 'Within 2 weeks',
            self::OneMonth => 'Within 1 month',
            self::TwoMonths => 'Within 2 months',
            self::ThreeMonths => 'Within 3 months',
            self::Flexible => 'Flexible',
        };
    }
}
