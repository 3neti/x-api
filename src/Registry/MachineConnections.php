<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Registry;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;

final readonly class MachineConnections
{
    public function __construct(private ConnectionInterface $database) {}

    public function forOwner(string $ownerType, string $ownerId): Collection
    {
        return $this->database->table('x_api_machine_connections')
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->orderBy('name')
            ->get();
    }

    public function create(string $ownerType, string $ownerId, string $name, string $provider, string $environment): int
    {
        return $this->database->table('x_api_machine_connections')->insertGetId([
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'name' => $name,
            'provider' => $provider,
            'environment' => $environment,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function commission(
        string $ownerType,
        string $ownerId,
        int $connectionId,
        string $clientId,
        int $merchantId,
        string $profile,
    ): bool {
        return $this->database->table('x_api_machine_connections')
            ->where('id', $connectionId)
            ->where('owner_type', $ownerType)
            ->where('owner_id', $ownerId)
            ->whereNull('partner_client_id')
            ->update([
                'partner_client_id' => $clientId,
                'merchant_id' => $merchantId,
                'profile' => $profile,
                'updated_at' => now(),
            ]) === 1;
    }

    public function adoptLegacyDevices(
        string $ownerType,
        string $ownerId,
        string $clientId,
        string $provider,
        string $environment,
        string $profile,
        string $name,
    ): void {
        $this->database->transaction(function () use ($ownerType, $ownerId, $clientId, $provider, $environment, $profile, $name): void {
            $legacy = $this->database->table('x_api_machines')
                ->where('partner_client_id', $clientId)
                ->where('environment', $environment)
                ->whereNull('connection_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'merchant_id']);

            foreach ($legacy->groupBy('merchant_id') as $merchantId => $devices) {
                $connectionId = $this->create($ownerType, $ownerId, $name, $provider, $environment);
                $this->commission($ownerType, $ownerId, $connectionId, $clientId, (int) $merchantId, $profile);

                $this->database->table('x_api_machines')
                    ->whereIn('id', $devices->pluck('id'))
                    ->update(['connection_id' => $connectionId]);
            }
        });
    }

    public function addDevice(
        string $ownerType,
        string $ownerId,
        int $connectionId,
        string $clientId,
        string $profile,
        string $deviceId,
        string $name,
    ): bool {
        return $this->database->transaction(function () use ($ownerType, $ownerId, $connectionId, $clientId, $profile, $deviceId, $name): bool {
            $connection = $this->database->table('x_api_machine_connections')
                ->where('id', $connectionId)
                ->where('owner_type', $ownerType)
                ->where('owner_id', $ownerId)
                ->where('partner_client_id', $clientId)
                ->where('profile', $profile)
                ->whereNotNull('merchant_id')
                ->lockForUpdate()
                ->first();

            if ($connection === null) {
                return false;
            }

            return $this->database->table('x_api_machines')->insertOrIgnore([
                'connection_id' => $connectionId,
                'merchant_id' => $connection->merchant_id,
                'partner_client_id' => $connection->partner_client_id,
                'environment' => $connection->environment,
                'device_no' => $deviceId,
                'name' => $name,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]) === 1;
        });
    }
}
