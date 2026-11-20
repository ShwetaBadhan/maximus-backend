<?php

namespace App\Support;

use App\Models\Job;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class JobView
{
    private const CURRENCY_SYMBOLS = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'AED' => 'AED ',
        'SAR' => 'SAR ',
    ];

    private const PERIOD_LABELS = [
        'year' => 'yr',
        'month' => 'mo',
        'hour' => 'hr',
    ];

    public static function salary(Job $job): string
    {
        if ($job->salary_negotiable) {
            return 'Negotiable';
        }

        $currency = (string) $job->salary_currency;
        $symbol = self::CURRENCY_SYMBOLS[$currency] ?? ($currency !== '' ? $currency.' ' : '');
        $period = self::PERIOD_LABELS[$job->salary_period?->value ?? ''] ?? $job->salary_period?->value;

        $min = $job->salary_min === null ? null : (float) $job->salary_min;
        $max = $job->salary_max === null ? null : (float) $job->salary_max;

        if ($min !== null && $max !== null) {
            return $symbol.number_format($min).' - '.$symbol.number_format($max).' / '.$period;
        }

        if ($min !== null) {
            return 'From '.$symbol.number_format($min).' / '.$period;
        }

        if ($max !== null) {
            return 'Up to '.$symbol.number_format($max).' / '.$period;
        }

        return 'Salary not disclosed';
    }

    public static function date(?CarbonInterface $value): ?string
    {
        return $value?->format('M j, Y');
    }

    public static function dateTime(?CarbonInterface $value): ?string
    {
        return $value?->format('M j, Y, g:i A');
    }

    public static function ago(?CarbonInterface $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value->isFuture()) {
            return self::date($value);
        }

        return Carbon::parse($value)->diffForHumans();
    }
}
