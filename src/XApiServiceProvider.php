<?php

declare(strict_types=1);

namespace LBHurtado\XApi;

use Illuminate\Support\ServiceProvider;
use LBHurtado\XApi\Console\ImportLegacyRegistryCommand;
use LBHurtado\XApi\Contracts\DeviceRegistry;
use LBHurtado\XApi\Contracts\MachineRegistry;
use LBHurtado\XApi\Contracts\ManageDeviceRegistry;
use LBHurtado\XApi\Registry\DatabaseMachineRegistry;

final class XApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/x-api.php', 'x-api');
        $this->app->singleton(DriverRegistry::class);
        $this->app->bindIf(ManageDeviceRegistry::class, DatabaseMachineRegistry::class);
        $this->app->bindIf(DeviceRegistry::class, DatabaseMachineRegistry::class);
        $this->app->bindIf(MachineRegistry::class, DatabaseMachineRegistry::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        if ($this->app->runningInConsole()) {
            $this->commands([ImportLegacyRegistryCommand::class]);
        }
        $this->publishes([__DIR__.'/../config/x-api.php' => config_path('x-api.php')], 'x-api-config');
    }
}
