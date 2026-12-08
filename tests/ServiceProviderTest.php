<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use LBHurtado\XApi\Contracts\MachineRegistry;
use LBHurtado\XApi\Data\MachineProduct;
use LBHurtado\XApi\XApiServiceProvider;
use PHPUnit\Framework\TestCase;

final class ServiceProviderTest extends TestCase
{
    public function test_host_machine_registry_binding_is_preserved(): void
    {
        $app = new Container;
        $app->instance('config', new class
        {
            public function get(string $key, mixed $default = null): mixed
            {
                return $default;
            }

            public function set(string $key, mixed $value): void {}
        });
        $custom = new class implements MachineRegistry
        {
            public function findProduct(string $environment, string $deviceNo, string $productId): ?MachineProduct
            {
                return null;
            }
        };
        $app->instance(MachineRegistry::class, $custom);
        (new XApiServiceProvider($app))->register();
        self::assertSame($custom, $app->make(MachineRegistry::class));
    }
}
