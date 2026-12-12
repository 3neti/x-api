<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Contracts;

use LBHurtado\XApi\Data\RegisteredDevice;

interface DeviceRegistry
{
    public function findActive(string $environment, string $deviceId): ?RegisteredDevice;
}
