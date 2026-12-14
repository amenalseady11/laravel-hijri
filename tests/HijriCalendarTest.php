<?php

namespace Ameen\Hijri\Tests;

use Ameen\Hijri\Facades\Hijri;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class HijriCalendarTest extends TestCase
{
    /** Dates published by Umm al-Qura (the official Saudi calendar). */
    public static function anchors(): array
    {
        return [
            '1 Ramadan 1447' => ['2026-02-18', 1447, 9, 1],
            '1 Safar 1448' => ['2026-07-15', 1448, 2, 1],
            '1 Muharram 1446' => ['2024-07-07', 1446, 1, 1],
        ];
    }

    #[Test]
    #[DataProvider('anchors')]
    public function it_converts_gregorian_to_hijri(string $gregorian, int $y, int $m, int $d): void
    {
        $hijri = Hijri::fromGregorian($gregorian);

        $this->assertSame([$y, $m, $d], [$hijri->year, $hijri->month, $hijri->day]);
    }

    #[Test]
    #[DataProvider('anchors')]
    public function it_converts_hijri_to_gregorian(string $gregorian, int $y, int $m, int $d): void
    {
        $this->assertSame($gregorian, Hijri::toGregorian($y, $m, $d)->toDateString());
    }

    #[Test]
    public function a_round_trip_over_many_years_gives_the_same_day(): void
    {
        $date = CarbonImmutable::parse('2000-01-01');
        $end = CarbonImmutable::parse('2040-01-01');

        while ($date < $end) {
            $this->assertSame($date->toDateString(), Hijri::fromGregorian($date)->toGregorian()->toDateString());
            $date = $date->addDays(13);
        }
    }

    #[Test]
    public function late_night_times_stay_on_the_same_calendar_day(): void
    {
        $lateNight = CarbonImmutable::parse('2026-02-17 23:59:00', 'Asia/Riyadh');
        $earlyMorning = CarbonImmutable::parse('2026-02-18 00:01:00', 'Asia/Riyadh');

        $this->assertSame('1447-08-29', Hijri::fromGregorian($lateNight)->toDateString());
        $this->assertSame('1447-09-01', Hijri::fromGregorian($earlyMorning)->toDateString());
    }

    #[Test]
    public function it_formats_in_arabic_and_english(): void
    {
        $date = Hijri::create(1447, 9, 1);

        $this->assertSame('1 رمضان 1447', $date->format(locale: 'ar'));
        $this->assertSame('رمضان', $date->monthName('ar'));
        $this->assertSame('الأربعاء', $date->dayName('ar'));
        $this->assertSame('Wednesday', $date->dayName('en'));
        $this->assertStringContainsString('Ramadan', $date->format('d MMMM y', 'en'));
        $this->assertSame('01/09/1447', $date->format('dd/MM/y'));
        $this->assertSame('1447-09-01', $date->toDateString());
        $this->assertTrue($date->isRamadan());
    }

    #[Test]
    public function it_can_print_arabic_indic_digits(): void
    {
        config(['hijri.numerals' => 'arabic']);
        $this->app->forgetInstance(\Ameen\Hijri\HijriCalendar::class);
        Hijri::clearResolvedInstances();

        $this->assertSame('١ رمضان ١٤٤٧', Hijri::create(1447, 9, 1)->format(locale: 'ar'));
    }

    #[Test]
    public function it_parses_strings_and_rejects_days_that_do_not_exist(): void
    {
        $this->assertSame('1448-06-23', Hijri::parse('1448/6/23')->toDateString());
        $this->assertSame('1448-06-23', Hijri::parse('١٤٤٨-٠٦-٢٣')->toDateString());

        $short = null;
        for ($m = 1; $m <= 12; $m++) {
            if (Hijri::daysInMonth(1447, $m) === 29) {
                $short = $m;
                break;
            }
        }

        $this->assertNotNull($short);
        $this->assertFalse(Hijri::isValid(1447, $short, 30));
        $this->assertTrue(Hijri::isValid(1447, $short, 29));
        $this->assertFalse(Hijri::isValidString('1447-13-01'));
        $this->assertFalse(Hijri::isValidString('not a date'));

        $this->expectException(InvalidArgumentException::class);
        Hijri::create(1447, $short, 30);
    }

    #[Test]
    public function it_adds_hijri_days_months_and_years(): void
    {
        $date = Hijri::create(1447, 8, 29);

        $this->assertSame('1447-09-01', $date->addDays(1)->toDateString());
        $this->assertSame('1447-08-28', $date->subDays(1)->toDateString());
        $this->assertSame('1448-08-29', $date->addYears(1)->toDateString());
        $this->assertSame('1447-09-29', $date->addMonths(1)->toDateString());
        $this->assertSame(1, $date->startOfMonth()->day);
        $this->assertSame($date->daysInMonth(), $date->endOfMonth()->day);
    }

    #[Test]
    public function it_lists_month_names(): void
    {
        $names = Hijri::monthNames('ar');

        $this->assertCount(12, $names);
        $this->assertSame('محرم', $names[1]);
        $this->assertSame('رمضان', $names[9]);
    }

    #[Test]
    public function it_serializes_to_json(): void
    {
        $json = json_decode(json_encode(Hijri::create(1447, 9, 1)), true);

        $this->assertSame('1447-09-01', $json['date']);
        $this->assertSame('2026-02-18', $json['gregorian']);
    }
}
