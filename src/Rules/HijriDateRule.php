<?php

namespace Ameen\Hijri\Rules;

use Ameen\Hijri\HijriCalendar;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A Hijri date written as 1448-06-23 or 1448/6/23 that exists in the calendar (no 30 Safar in a 29-day year). */
class HijriDateRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! app(HijriCalendar::class)->isValidString($value)) {
            $fail('hijri::validation.hijri_date')->translate();
        }
    }
}
