<?php

namespace Ameen\Hijri;

use Carbon\CarbonImmutable;
use JsonSerializable;
use Stringable;

/**
 * One Hijri calendar day. Immutable: every change returns a new instance.
 */
final class HijriDate implements JsonSerializable, Stringable
{
    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly int $day,
        private readonly HijriCalendar $calendar,
    ) {}

    /** Format with an ICU pattern, for example "EEEE d MMMM y" or "dd/MM/y". */
    public function format(?string $pattern = null, ?string $locale = null): string
    {
        return $this->calendar->formatParts($this->year, $this->month, $this->day, $pattern, $locale);
    }

    public function monthName(?string $locale = null): string
    {
        return $this->format('MMMM', $locale);
    }

    public function dayName(?string $locale = null): string
    {
        return $this->format('EEEE', $locale);
    }

    public function daysInMonth(): int
    {
        return $this->calendar->daysInMonth($this->year, $this->month);
    }

    public function toGregorian(): CarbonImmutable
    {
        return $this->calendar->toGregorian($this->year, $this->month, $this->day);
    }

    /** "1448-06-23" */
    public function toDateString(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    public function addDays(int $days): self
    {
        return $this->calendar->add($this, $days, 'days');
    }

    public function subDays(int $days): self
    {
        return $this->addDays(-$days);
    }

    /** Adds Hijri months. The day is kept, or set to the last day if the new month is shorter. */
    public function addMonths(int $months): self
    {
        return $this->calendar->add($this, $months, 'months');
    }

    public function subMonths(int $months): self
    {
        return $this->addMonths(-$months);
    }

    public function addYears(int $years): self
    {
        return $this->calendar->add($this, $years, 'years');
    }

    public function subYears(int $years): self
    {
        return $this->addYears(-$years);
    }

    public function startOfMonth(): self
    {
        return new self($this->year, $this->month, 1, $this->calendar);
    }

    public function endOfMonth(): self
    {
        return new self($this->year, $this->month, $this->daysInMonth(), $this->calendar);
    }

    public function equalTo(self $other): bool
    {
        return $this->toDateString() === $other->toDateString();
    }

    /** Whether this is Ramadan (month 9). */
    public function isRamadan(): bool
    {
        return $this->month === 9;
    }

    public function jsonSerialize(): array
    {
        return [
            'year' => $this->year,
            'month' => $this->month,
            'day' => $this->day,
            'date' => $this->toDateString(),
            'formatted' => $this->format(),
            'gregorian' => $this->toGregorian()->toDateString(),
        ];
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
