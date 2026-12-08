<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Contracts;

interface AuthorizationDelivery
{
    /** @param array<string, mixed> $metadata */
    public function deliver(string $deviceNo, string $orderNo, array $metadata, array $connection = []): void;
}
