<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Registry;

use Illuminate\Database\ConnectionInterface;
use LBHurtado\XApi\Contracts\MachineRegistry;
use LBHurtado\XApi\Data\MachineProduct;

final readonly class DatabaseMachineRegistry implements MachineRegistry
{
    public function __construct(private ConnectionInterface $database) {}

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
