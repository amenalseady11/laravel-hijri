<?php

namespace Ameen\Hijri\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Ameen\Hijri\HijriDate today()
 * @method static \Ameen\Hijri\HijriDate fromGregorian(\DateTimeInterface|string|int|null $date = null)
 * @method static \Carbon\CarbonImmutable toGregorian(int $year, int $month, int $day)
 * @method static \Ameen\Hijri\HijriDate create(int $year, int $month, int $day)
 * @method static \Ameen\Hijri\HijriDate parse(string $value)
 * @method static bool isValid(int $year, int $month, int $day)
 * @method static bool isValidString(mixed $value)
 * @method static int daysInMonth(int $year, int $month)
 * @method static array monthNames(?string $locale = null)
 *
 * @see \Ameen\Hijri\HijriCalendar
 */
class Hijri extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ameen\Hijri\HijriCalendar::class;
    }
}
