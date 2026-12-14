<?php

namespace Ameen\Hijri;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use DateTimeZone;
use IntlCalendar;
use IntlDateFormatter;
use InvalidArgumentException;

/**
 * Converts between Gregorian and Hijri dates with the ICU calendar that ships with PHP's intl extension.
 */
class HijriCalendar
{
    public function __construct(
        protected string $calendar = 'islamic-umalqura',
        protected ?string $locale = null,
        protected string $numerals = 'latin',
        protected ?string $timezone = null,
        protected string $format = 'd MMMM y',
    ) {
        if (! extension_loaded('intl')) {
            throw new \RuntimeException('The intl PHP extension is required for Hijri dates.');
        }
    }

    /** Today's Hijri date. */
    public function today(): HijriDate
    {
        return $this->fromGregorian(CarbonImmutable::now($this->timezone()));
    }

    /** The Hijri date for a Gregorian date, a Carbon instance or a date string. */
    public function fromGregorian(DateTimeInterface|string|int|null $date = null): HijriDate
    {
        $date = match (true) {
            $date === null => CarbonImmutable::now($this->timezone()),
            is_int($date) => CarbonImmutable::createFromTimestamp($date, $this->timezone()),
            is_string($date) => CarbonImmutable::parse($date, $this->timezone()),
            default => CarbonImmutable::instance($date),
        };

        // Work on the calendar day only, at noon, so time zones can't push it a day over.
        $noon = CarbonImmutable::create($date->year, $date->month, $date->day, 12, 0, 0, 'UTC');

        $cal = $this->intlCalendar();
        $cal->setTime($noon->getTimestamp() * 1000);

        return new HijriDate(
            $cal->get(IntlCalendar::FIELD_YEAR),
            $cal->get(IntlCalendar::FIELD_MONTH) + 1,
            $cal->get(IntlCalendar::FIELD_DAY_OF_MONTH),
            $this,
        );
    }

    /** The Gregorian date (at midnight in the configured time zone) for a Hijri date. */
    public function toGregorian(int $year, int $month, int $day): CarbonImmutable
    {
        if (! $this->isValid($year, $month, $day)) {
            throw new InvalidArgumentException("{$year}-{$month}-{$day} is not a valid Hijri date.");
        }

        $cal = $this->intlCalendar();
        $cal->clear();
        $cal->set($year, $month - 1, $day, 12, 0, 0);

        $utc = CarbonImmutable::createFromTimestamp(intdiv((int) $cal->getTime(), 1000), 'UTC');

        return CarbonImmutable::create($utc->year, $utc->month, $utc->day, 0, 0, 0, $this->timezone());
    }

    /** Make a Hijri date from its parts. */
    public function create(int $year, int $month, int $day): HijriDate
    {
        if (! $this->isValid($year, $month, $day)) {
            throw new InvalidArgumentException("{$year}-{$month}-{$day} is not a valid Hijri date.");
        }

        return new HijriDate($year, $month, $day, $this);
    }

    /** Read a Hijri date written as 1448-06-23, 1448/6/23 or with Arabic-Indic digits. */
    public function parse(string $value): HijriDate
    {
        $parts = $this->split($value);

        if ($parts === null) {
            throw new InvalidArgumentException("[{$value}] is not a Hijri date in Y-m-d form.");
        }

        return $this->create(...$parts);
    }

    /** Whether a string is a valid Hijri date in Y-m-d or Y/m/d form. */
    public function isValidString(mixed $value): bool
    {
        if (! is_string($value) || ($parts = $this->split($value)) === null) {
            return false;
        }

        return $this->isValid(...$parts);
    }

    public function isValid(int $year, int $month, int $day): bool
    {
        if ($year < 1 || $month < 1 || $month > 12 || $day < 1) {
            return false;
        }

        return $day <= $this->daysInMonth($year, $month);
    }

    /** 29 or 30, as the calendar has it for that month. */
    public function daysInMonth(int $year, int $month): int
    {
        $cal = $this->intlCalendar();
        $cal->clear();
        $cal->set($year, $month - 1, 1, 12, 0, 0);

        return $cal->getActualMaximum(IntlCalendar::FIELD_DAY_OF_MONTH);
    }

    /**
     * The twelve month names in a locale, keyed 1 to 12.
     *
     * @return array<int, string>
     */
    public function monthNames(?string $locale = null): array
    {
        $names = [];
        for ($m = 1; $m <= 12; $m++) {
            $names[$m] = $this->formatParts(1440, $m, 1, 'MMMM', $locale);
        }

        return $names;
    }

    /** Move a Hijri date by days, months or years with the calendar's own rules. */
    public function add(HijriDate $date, int $amount, string $unit): HijriDate
    {
        $field = match ($unit) {
            'day', 'days' => IntlCalendar::FIELD_DAY_OF_MONTH,
            'month', 'months' => IntlCalendar::FIELD_MONTH,
            'year', 'years' => IntlCalendar::FIELD_YEAR,
            default => throw new InvalidArgumentException("Unknown unit [{$unit}]."),
        };

        $cal = $this->intlCalendar();
        $cal->clear();
        $cal->set($date->year, $date->month - 1, $date->day, 12, 0, 0);
        $cal->add($field, $amount);

        return new HijriDate(
            $cal->get(IntlCalendar::FIELD_YEAR),
            $cal->get(IntlCalendar::FIELD_MONTH) + 1,
            $cal->get(IntlCalendar::FIELD_DAY_OF_MONTH),
            $this,
        );
    }

    /** Format a Hijri date with an ICU pattern such as "EEEE d MMMM y". */
    public function formatParts(int $year, int $month, int $day, ?string $pattern = null, ?string $locale = null): string
    {
        $cal = $this->intlCalendar();
        $cal->clear();
        $cal->set($year, $month - 1, $day, 12, 0, 0);

        $formatter = new IntlDateFormatter(
            $this->icuLocale($locale),
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'UTC',
            IntlDateFormatter::TRADITIONAL,
            $pattern ?? $this->format,
        );

        $formatted = $formatter->format($cal);

        if ($formatted === false) {
            throw new InvalidArgumentException('Could not format the Hijri date: '.$formatter->getErrorMessage());
        }

        return $formatted;
    }

    public function locale(): string
    {
        return $this->locale ?? (function_exists('app') && app()->bound('translator') ? app()->getLocale() : 'en');
    }

    protected function icuLocale(?string $locale): string
    {
        $locale = str_replace('-', '_', $locale ?? $this->locale());
        $keywords = 'calendar='.$this->calendar;

        if ($this->numerals === 'latin') {
            $keywords .= ';numbers=latn';
        } elseif ($this->numerals === 'arabic') {
            $keywords .= ';numbers=arab';
        }

        return $locale.'@'.$keywords;
    }

    protected function intlCalendar(): IntlCalendar
    {
        $cal = IntlCalendar::createInstance('UTC', 'en_US@calendar='.$this->calendar);
        $cal->setLenient(true);

        return $cal;
    }

    protected function timezone(): DateTimeZone
    {
        return new DateTimeZone($this->timezone ?? date_default_timezone_get());
    }

    /** @return array{0: int, 1: int, 2: int}|null */
    protected function split(string $value): ?array
    {
        $value = strtr(trim($value), [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        if (! preg_match('/^(\d{1,4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $value, $m)) {
            return null;
        }

        return [(int) $m[1], (int) $m[2], (int) $m[3]];
    }
}
