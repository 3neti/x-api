<?php

declare(strict_types=1);

namespace LBHurtado\XApi;

use InvalidArgumentException;
use LBHurtado\XApi\Contracts\Driver;

final class DriverRegistry
{
    /** @var array<string, Driver> */
    private array $drivers = [];

    public function register(Driver $driver): void
    {
        $key = $driver->key();
        if ($key === '' || isset($this->drivers[$key])) {
            throw new InvalidArgumentException("Invalid or duplicate driver: {$key}");
        }
        $this->drivers[$key] = $driver;
    }

    public function get(string $key): Driver
    {
        return $this->drivers[$key] ?? throw new InvalidArgumentException("Unknown driver: {$key}");
    }
}
