<?php

namespace Ameen\Hijri\Casts;

use Ameen\Hijri\HijriCalendar;
use Ameen\Hijri\HijriDate;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps a normal Gregorian date column in the database and hands you a HijriDate in PHP.
 *
 * You can assign a HijriDate, a Carbon instance, a Gregorian date string,
 * or a Hijri string such as "1448-09-01" (years below 1600 are read as Hijri).
 */
class AsHijriDate implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?HijriDate
    {
        return $value === null ? null : app(HijriCalendar::class)->fromGregorian(substr((string) $value, 0, 10));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $calendar = app(HijriCalendar::class);

        return match (true) {
            $value === null => null,
            $value instanceof HijriDate => $value->toGregorian()->toDateString(),
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_string($value) && $calendar->isValidString($value) && (int) $value < 1600 => $calendar->parse($value)->toGregorian()->toDateString(),
            default => $calendar->fromGregorian($value)->toGregorian()->toDateString(),
        };
    }
}
