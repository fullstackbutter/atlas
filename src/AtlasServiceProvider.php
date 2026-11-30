<?php

namespace Butter\Atlas;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;

final class AtlasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/atlas.php', 'atlas');

        // Pdf and Data resolve from the container with this connection. Rebind it to swap key, host or client.
        $this->app->bind(Connection::class, function (Application $app): Connection {
            $config = $app->make('config');
            $key = $config->get('atlas.key');
            $url = $config->get('atlas.url');
            $timeout = $config->get('atlas.timeout');

            return new Connection(
                $app->make(Factory::class),
                is_string($key) ? $key : null,
                is_string($url) && $url !== '' ? $url : 'https://api.butter.pub',
                is_numeric($timeout) ? (int) $timeout : 30,
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/atlas.php' => config_path('atlas.php')], 'atlas-config');
    }
}
