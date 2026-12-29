<?php

namespace App\Rules;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Refuses a date whose year was mistyped: typing "26" gives the year 26, not 2026.
 * To use after `date` or `date_format`, which say when the value is not a date at all.
 */
class PlausibleDate implements ValidationRule
{
    /**
     * Old enough for the first payment of a loan signed long ago.
     */
    public const int EARLIEST_YEAR = 1980;

    public function __construct(private int $yearsAhead = 50) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $date = is_string($value) ? rescue(fn () => CarbonImmutable::parse($value), report: false) : null;

        if ($date === null) {
            return;
        }

        if ($date->year < self::EARLIEST_YEAR || $date->greaterThan(CarbonImmutable::today()->addYears($this->yearsAhead))) {
            $fail(__('Check the year of this date.'));
        }
    }
}
