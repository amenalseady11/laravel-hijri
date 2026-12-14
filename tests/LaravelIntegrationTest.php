<?php

namespace Ameen\Hijri\Tests;

use Ameen\Hijri\Casts\AsHijriDate;
use Ameen\Hijri\HijriDate;
use Ameen\Hijri\Rules\HijriDateRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;

class LaravelIntegrationTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('database.default', 'testing');
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->date('starts_on')->nullable();
        });
    }

    #[Test]
    public function carbon_has_hijri_macros(): void
    {
        $date = Carbon::parse('2026-02-18');

        $this->assertInstanceOf(HijriDate::class, $date->toHijri());
        $this->assertSame('1 رمضان 1447', $date->hijriFormat(locale: 'ar'));
        $this->assertSame('2026-02-18', Carbon::fromHijri(1447, 9, 1)->toDateString());
        $this->assertInstanceOf(Carbon::class, Carbon::fromHijri(1447, 9, 1));
    }

    #[Test]
    public function blade_directive_prints_the_hijri_date(): void
    {
        app()->setLocale('ar');

        $this->assertSame('1 رمضان 1447', trim(Blade::render('@hijri("2026-02-18")')));
    }

    #[Test]
    public function validation_rule_and_string_rule(): void
    {
        $this->assertTrue(Validator::make(['d' => '1447-09-01'], ['d' => 'hijri_date'])->passes());
        $this->assertTrue(Validator::make(['d' => '1447-09-31'], ['d' => [new HijriDateRule]])->fails());

        $validator = Validator::make(['d' => 'x'], ['d' => 'hijri_date']);
        $this->assertSame('The d must be a valid Hijri date (for example 1448-06-23).', $validator->errors()->first('d'));
    }

    #[Test]
    public function eloquent_cast_stores_gregorian_and_reads_hijri(): void
    {
        $contract = Contract::create(['starts_on' => '1447-09-01']);

        $this->assertSame('2026-02-18', $contract->getAttributes()['starts_on']);
        $this->assertSame('1447-09-01', $contract->fresh()->starts_on->toDateString());

        $contract->update(['starts_on' => Carbon::parse('2026-07-15')]);
        $this->assertSame('1448-02-01', $contract->fresh()->starts_on->toDateString());
    }
}

class Contract extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['starts_on' => AsHijriDate::class];
}
