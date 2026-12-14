# Laravel Hijri

[![tests](https://github.com/amenalseady11/laravel-hijri/actions/workflows/tests.yml/badge.svg)](https://github.com/amenalseady11/laravel-hijri/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

Accurate **Umm al-Qura** Hijri dates for Laravel: Carbon macros, Hijri ↔ Gregorian, Arabic and English month names, Hijri date maths, a Blade directive, a validation rule and an Eloquent cast.

[العربية ↓](#بالعربي)

## Why

Hijri dates are needed in almost every Saudi system: contracts, iqama expiry, HR, government forms. The popular Laravel Hijri packages are either no longer updated (one of the most downloaded had its last release in 2020) or ship their own conversion tables that drift by a day.

This package uses the **ICU Umm al-Qura calendar** that ships inside PHP's `intl` extension, the same calendar data used by browsers and operating systems. Its tests check dates published by Umm al-Qura (for example 1 Ramadan 1447 = 18 February 2026) and run a round trip over 40 years.

- `now()->toHijri()` and `Carbon::fromHijri(1448, 9, 1)`
- Month and day names in any language ICU knows (Arabic, English, Urdu, Turkish, Indonesian…)
- Latin or Arabic-Indic digits
- Add Hijri days, months and years (a 29-day month is handled for you)
- `hijri_date` validation rule that rejects days that don't exist (30 of a 29-day month)
- `AsHijriDate` cast: keep a normal `date` column, work with Hijri in PHP

## Requirements

PHP 8.2+ with the `intl` extension (it's on by default in most hosts, Laravel Sail and Forge).

## Install

```bash
composer require amenalseady11/laravel-hijri
php artisan vendor:publish --tag=hijri-config   # optional
```

## Usage

### Carbon

```php
use Illuminate\Support\Carbon;

$date = Carbon::parse('2026-12-14');

$hijri = $date->toHijri();
$hijri->year;          // 1448
$hijri->month;         // 7
$hijri->day;           // 5
$hijri->toDateString(); // "1448-07-05"

$date->hijriFormat();                          // "5 رجب 1448" (app locale ar)
$date->hijriFormat('EEEE d MMMM y', 'en');     // "Monday 5 Rajab 1448"

Carbon::fromHijri(1447, 9, 1)->toDateString(); // "2026-02-18"
```

### The facade

```php
use Ameen\Hijri\Facades\Hijri;

Hijri::today();
Hijri::fromGregorian('2026-07-15');      // 1448-02-01
Hijri::toGregorian(1448, 2, 1);          // CarbonImmutable 2026-07-15
Hijri::parse('١٤٤٨/٦/٢٣');               // Arabic digits are fine
Hijri::daysInMonth(1447, 9);             // 29 or 30
Hijri::monthNames('ar');                 // [1 => 'محرم', 2 => 'صفر', …]

$expiry = Hijri::parse('1448-08-29')->addMonths(1);   // Hijri maths
$expiry->isRamadan();                                  // true
$expiry->toGregorian();                                // back to Carbon
```

Formatting uses [ICU patterns](https://unicode-org.github.io/icu/userguide/format_parse/datetime/#date-field-symbol-table): `d MMMM y`, `dd/MM/y`, `EEEE d MMMM y`.

### Blade

```blade
<p>{{ __('Date') }}: @hijri($invoice->created_at)</p>
<p>{{ $invoice->created_at->hijriFormat('EEEE d MMMM y') }}</p>
```

### Validation

```php
$request->validate([
    'hijri_birth_date' => ['required', 'hijri_date'],          // 1448-06-23 or 1448/6/23
    'expiry'           => ['required', new \Ameen\Hijri\Rules\HijriDateRule],
]);
```

### Eloquent cast

```php
use Ameen\Hijri\Casts\AsHijriDate;

class Contract extends Model
{
    protected $casts = ['starts_on' => AsHijriDate::class];
}

$contract->starts_on = '1447-09-01';   // stored as 2026-02-18
$contract->starts_on->monthName();     // "رمضان"
```

The column stays a normal Gregorian `date`, so sorting, indexes and `whereDate` keep working.

### Configuration

| Key | Default | |
| --- | --- | --- |
| `calendar` | `islamic-umalqura` | Also `islamic-civil` or `islamic` |
| `locale` | `null` | `null` follows `app()->getLocale()` |
| `numerals` | `latin` | `latin` (1448), `arabic` (١٤٤٨) or `auto` |
| `timezone` | `null` | Uses `app.timezone` |
| `format` | `d MMMM y` | Default ICU pattern |

## A note on accuracy

Umm al-Qura is the official calendar in Saudi Arabia. The start of Ramadan, Shawwal and Dhul Hijjah is still decided by moon sighting, so on those days the announced date can differ from the calendar by one day.

## Testing

```bash
composer test
```

---

## بالعربي

حزمة Laravel للتاريخ الهجري **بتقويم أم القرى** الرسمي في السعودية، تعتمد على مكتبة ICU الموجودة داخل إضافة `intl` في PHP، فما فيها جداول يدوية تخطئ بيوم.

### وش تقدّم؟

- تحويل من الميلادي للهجري والعكس: `now()->toHijri()` و `Carbon::fromHijri(1448, 9, 1)`
- أسماء الأشهر والأيام بالعربي والإنجليزي وغيرها، وأرقام لاتينية أو عربية (١٤٤٨)
- إضافة أيام وأشهر وسنوات هجرية بشكل صحيح
- قاعدة تحقق `hijri_date` ترفض التواريخ غير الموجودة (مثل 30 من شهر 29 يوم)
- Cast للـ Eloquent: العمود يبقى تاريخ ميلادي عادي، وتتعامل معه هجري في الكود
- Directive للـ Blade: `@hijri($date)`

### التثبيت

```bash
composer require amenalseady11/laravel-hijri
```

### أمثلة

```php
Carbon::parse('2026-12-14')->hijriFormat();              // "5 رجب 1448"
Carbon::parse('2026-12-14')->hijriFormat('EEEE d MMMM y'); // "الاثنين 5 رجب 1448"
Carbon::fromHijri(1447, 9, 1);            // 2026-02-18

Hijri::parse('1448-08-29')->addMonths(1); // 1448-09-29
```

> بداية رمضان وشوال وذي الحجة تُحدد بالرؤية، فقد يختلف الإعلان الرسمي عن التقويم بيوم.

## License

MIT. See [LICENSE](LICENSE).
