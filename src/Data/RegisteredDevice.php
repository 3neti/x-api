<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Data;

final readonly class RegisteredDevice
{
    public function __construct(
        public string $deviceId,
        public string $environment,
        public string $merchantNumber,
        public string $partnerClientId,
    ) {}
}
