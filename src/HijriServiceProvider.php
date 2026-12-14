<?php

namespace Ameen\Hijri;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class HijriServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/hijri.php', 'hijri');

        $this->app->singleton(HijriCalendar::class, function ($app) {
            $config = $app['config']->get('hijri');

            return new HijriCalendar(
                calendar: $config['calendar'] ?? 'islamic-umalqura',
                locale: $config['locale'] ?? null,
                numerals: $config['numerals'] ?? 'latin',
                timezone: $config['timezone'] ?? $app['config']->get('app.timezone'),
                format: $config['format'] ?? 'd MMMM y',
            );
        });
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'hijri');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/hijri.php' => config_path('hijri.php')], 'hijri-config');
            $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/hijri')], 'hijri-lang');
        }

        $this->registerCarbonMacros();

        Blade::directive('hijri', fn (string $expression) => "<?php echo e(app(\\Ameen\\Hijri\\HijriCalendar::class)->fromGregorian({$expression})); ?>");

        Validator::extend('hijri_date', fn ($attribute, $value) => $this->app->make(HijriCalendar::class)->isValidString($value));
        Validator::replacer('hijri_date', fn ($message, $attribute, $rule, $parameters, $validator) => $validator->getTranslator()->get(
            'hijri::validation.hijri_date',
            ['attribute' => $validator->getDisplayableAttribute($attribute)],
        ));
    }

    protected function registerCarbonMacros(): void
    {
        foreach ([Carbon::class, CarbonImmutable::class] as $class) {
            $class::macro('toHijri', function (): HijriDate {
                /** @var \Carbon\CarbonInterface $this */
                return app(HijriCalendar::class)->fromGregorian($this);
            });

            $class::macro('hijriFormat', function (?string $pattern = null, ?string $locale = null): string {
                /** @var \Carbon\CarbonInterface $this */
                return app(HijriCalendar::class)->fromGregorian($this)->format($pattern, $locale);
            });

            $class::macro('fromHijri', static function (int $year, int $month, int $day) {
                // Bound to the class the macro is called on, so Illuminate\Support\Carbon gets its own type back.
                return static::instance(app(HijriCalendar::class)->toGregorian($year, $month, $day));
            });
        }
    }
}
