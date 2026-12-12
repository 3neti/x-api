<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Contracts;

interface ManageDeviceRegistry
{
    /** @param list<string> $clientIds
     * @return list<array{id: int, device_id: string, environment: string, name: string, enabled: bool, client_id: string}>
     */
    public function forClients(array $clientIds): array;

    /** @param list<string> $clientIds */
    public function addFromConnection(array $clientIds, int $sourceId, string $deviceId, string $name): bool;

    /** @param list<string> $clientIds */
    public function disable(array $clientIds, int $id): bool;
}
