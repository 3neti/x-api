<?php

declare(strict_types=1);

namespace LBHurtado\XApi\Registry;

use DomainException;
use Illuminate\Database\ConnectionInterface;

final readonly class ImportLegacyRegistry
{
    public function __construct(private ConnectionInterface $target) {}

    /** @return array{merchants: int, machines: int, products: int} */
    public function import(ConnectionInterface $source, bool $dryRun = true): array
    {
        $merchants = $source->table('organizations')->orderBy('id')->get();
        $machines = $source->table('machines')->orderBy('id')->get();
        $products = $source->table('products')->orderBy('id')->get();
        $counts = ['merchants' => $merchants->count(), 'machines' => $machines->count(), 'products' => $products->count()];
        if ($this->target->table('x_api_merchants')->exists() || $this->target->table('x_api_machines')->exists() || $this->target->table('x_api_products')->exists()) {
            throw new DomainException('Import requires an empty x-api registry.');
        }
        $merchantIds = $merchants->pluck('id')->all();
        $machineIds = $machines->pluck('id')->all();
        foreach ($machines as $machine) {
            if (! in_array($machine->organization_id, $merchantIds, true)) {
                throw new DomainException('A machine references a missing organization.');
            }
        }
        foreach ($products as $product) {
            if (! in_array($product->machine_id, $machineIds, true)) {
                throw new DomainException('A product references a missing machine.');
            }
        }
        if ($dryRun) {
            return $counts;
        }
        $this->target->transaction(function () use ($merchants, $machines, $products): void {
            $merchantMap = [];
            $machineMap = [];
            foreach ($merchants as $row) {
                $merchantMap[$row->id] = $this->target->table('x_api_merchants')->insertGetId(['name' => $row->name, 'merchant_number' => $row->merchant_number, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at]);
            }
            foreach ($machines as $row) {
                $machineMap[$row->id] = $this->target->table('x_api_machines')->insertGetId([
                    'merchant_id' => $merchantMap[$row->organization_id], 'device_no' => $row->device_no, 'environment' => $row->environment,
                    'name' => $row->name, 'status' => $row->status, 'partner_client_id' => null,
                    'legacy_partner_client_id' => $row->x_change_partner_api_client_id,
                    'firmware_version' => $row->firmware_version, 'location' => $row->location, 'last_seen_at' => $row->last_seen_at,
                    'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            }
            foreach ($products as $row) {
                $this->target->table('x_api_products')->insert(['machine_id' => $machineMap[$row->machine_id], 'product_id' => $row->product_id, 'name' => $row->name, 'amount_minor' => $row->amount_centavos, 'is_active' => $row->is_active, 'created_at' => $row->created_at, 'updated_at' => $row->updated_at]);
            }
        });

        return $counts;
    }
}
