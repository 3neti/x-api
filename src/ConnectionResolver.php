<?php

declare(strict_types=1);

namespace LBHurtado\XApi;

use InvalidArgumentException;
use LBHurtado\XApi\Contracts\Driver;

final readonly class ConnectionResolver
{
    public function __construct(private DriverRegistry $registry) {}

    public function driver(?string $connection = null): Driver
    {
        return $this->registry->get($this->settings($connection)['driver']);
    }

    /** @return array<string, mixed> */
    public function settings(?string $connection = null): array
    {
        $connection ??= config('x-api.default');
        if (! is_string($connection) || $connection === '') {
            throw new InvalidArgumentException('An API connection must be selected.');
        }
        $settings = config('x-api.connections.'.$connection);
        if (! is_array($settings) || ($settings['enabled'] ?? false) !== true || ! is_string($settings['driver'] ?? null)) {
            throw new InvalidArgumentException('The selected API connection is unavailable.');
        }

        return $settings;
    }
}
