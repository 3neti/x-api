<?php

declare(strict_types=1);

namespace LBHurtado\XApi;

use Illuminate\Support\ServiceProvider;

final class XApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/x-api.php', 'x-api');
        $this->app->singleton(DriverRegistry::class);
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/x-api.php' => config_path('x-api.php')], 'x-api-config');
    }
}
