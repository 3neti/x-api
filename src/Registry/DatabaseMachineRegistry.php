<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Registry;

use Illuminate\Database\ConnectionInterface;
use LBHurtado\XApi\Contracts\DeviceRegistry;
use LBHurtado\XApi\Contracts\MachineRegistry;
use LBHurtado\XApi\Data\MachineProduct;
use LBHurtado\XApi\Data\RegisteredDevice;

final readonly class DatabaseMachineRegistry implements DeviceRegistry, MachineRegistry
{
    public function __construct(private ConnectionInterface $database) {}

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
