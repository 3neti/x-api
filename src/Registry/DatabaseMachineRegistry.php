<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Registry;

use Illuminate\Database\ConnectionInterface;
use LBHurtado\XApi\Contracts\DeviceRegistry;
use LBHurtado\XApi\Contracts\MachineRegistry;
use LBHurtado\XApi\Contracts\ManageDeviceRegistry;
use LBHurtado\XApi\Data\MachineProduct;
use LBHurtado\XApi\Data\RegisteredDevice;

final readonly class DatabaseMachineRegistry implements DeviceRegistry, MachineRegistry, ManageDeviceRegistry
{
    public function __construct(private ConnectionInterface $database) {}

    public function forClients(array $clientIds): array
    {
        return $this->database->table('x_api_machines')->whereIn('partner_client_id', $clientIds)
            ->orderBy('id')->get(['id', 'device_no', 'environment', 'name', 'status', 'partner_client_id'])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'device_id' => (string) $row->device_no,
                'environment' => (string) $row->environment,
                'name' => (string) $row->name,
                'enabled' => $row->status === 'active',
                'client_id' => (string) $row->partner_client_id,
            ])->all();
    }

    public function addFromConnection(array $clientIds, int $sourceId, string $deviceId, string $name): bool
    {
        return $this->database->transaction(function () use ($clientIds, $sourceId, $deviceId, $name): bool {
            $source = $this->database->table('x_api_machines')->whereIn('partner_client_id', $clientIds)
                ->where('id', $sourceId)->where('status', 'active')->lockForUpdate()->first();
            if ($source === null) {
                return false;
            }

            return $this->database->table('x_api_machines')->insertOrIgnore([
                'merchant_id' => $source->merchant_id,
                'partner_client_id' => $source->partner_client_id,
                'environment' => $source->environment,
                'device_no' => $deviceId,
                'name' => $name,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]) === 1;
        });
    }

    public function disable(array $clientIds, int $id): bool
    {
        return $this->database->table('x_api_machines')->whereIn('partner_client_id', $clientIds)
            ->where('id', $id)->where('status', 'active')
            ->update(['status' => 'disabled', 'updated_at' => now()]) === 1;
    }

    public function findActive(string $environment, string $deviceId): ?RegisteredDevice
    {
        $record = $this->database->table('x_api_machines as machines')
            ->join('x_api_merchants as merchants', 'merchants.id', '=', 'machines.merchant_id')
            ->where('machines.environment', $environment)
            ->where('machines.device_no', $deviceId)
            ->where('machines.status', 'active')
            ->whereNotNull('machines.partner_client_id')
            ->first(['machines.device_no', 'machines.environment', 'machines.partner_client_id', 'merchants.merchant_number']);

        return $record === null ? null : new RegisteredDevice(
            (string) $record->device_no,
            (string) $record->environment,
            (string) $record->merchant_number,
            (string) $record->partner_client_id,
        );
    }

    public function findProduct(string $environment, string $deviceNo, string $productId): ?MachineProduct
    {
        $record = $this->database->table('x_api_machines as machines')
            ->join('x_api_merchants as merchants', 'merchants.id', '=', 'machines.merchant_id')
            ->join('x_api_products as products', 'products.machine_id', '=', 'machines.id')
            ->where('machines.environment', $environment)
            ->where('machines.device_no', $deviceNo)
            ->where('machines.status', 'active')
            ->where('products.product_id', $productId)
            ->where('products.is_active', true)
            ->select('machines.device_no', 'machines.environment', 'machines.partner_client_id', 'merchants.merchant_number', 'products.product_id', 'products.name', 'products.amount_minor')
            ->first();

        if ($record === null || $record->partner_client_id === null) {
            return null;
        }

        return new MachineProduct($record->device_no, $record->environment, $record->merchant_number, $record->product_id, $record->name, (int) $record->amount_minor, (string) $record->partner_client_id);
    }
}
