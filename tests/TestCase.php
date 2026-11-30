<?php

namespace Butter\Atlas\Tests;

use Butter\Atlas\AtlasServiceProvider;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [AtlasServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('atlas.key', 'abk_test_'.str_repeat('a', 64));
    }
}
