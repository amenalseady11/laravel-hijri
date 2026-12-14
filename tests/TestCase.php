<?php

namespace Ameen\Hijri\Tests;

use Ameen\Hijri\HijriServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [HijriServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.timezone', 'Asia/Riyadh');
    }
}
