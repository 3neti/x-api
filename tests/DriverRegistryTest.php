<?php

declare(strict_types=1);

require_once __DIR__.'/../src/Contracts/Driver.php';
require_once __DIR__.'/../src/DriverRegistry.php';

use LBHurtado\XApi\Contracts\Driver;
use LBHurtado\XApi\DriverRegistry;
use PHPUnit\Framework\TestCase;

final class DriverRegistryTest extends TestCase
{
    public function test_it_registers_and_resolves_a_driver(): void
    {
        $driver = new class implements Driver
        {
            public function key(): string
            {
                return 'jetinno';
            }
        };
        $registry = new DriverRegistry;
        $registry->register($driver);
        self::assertSame($driver, $registry->get('jetinno'));
    }

    public function test_it_rejects_duplicate_driver_keys(): void
    {
        $driver = new class implements Driver
        {
            public function key(): string
            {
                return 'jetinno';
            }
        };
        $registry = new DriverRegistry;
        $registry->register($driver);
        $this->expectException(InvalidArgumentException::class);
        $registry->register($driver);
    }

    public function test_it_rejects_unknown_drivers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new DriverRegistry)->get('missing');
    }
}
