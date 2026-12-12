<?php

declare(strict_types=1);

require_once __DIR__.'/../src/Contracts/MachineRegistry.php';
require_once __DIR__.'/../src/Data/MachineProduct.php';
require_once __DIR__.'/../src/Contracts/DeviceRegistry.php';
require_once __DIR__.'/../src/Contracts/ManageDeviceRegistry.php';
require_once __DIR__.'/../src/Data/RegisteredDevice.php';
require_once __DIR__.'/../src/Registry/DatabaseMachineRegistry.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use LBHurtado\XApi\Registry\DatabaseMachineRegistry;
use PHPUnit\Framework\TestCase;

final class DatabaseMachineRegistryTest extends TestCase
{
    public function test_it_only_resolves_active_commissioned_products_in_the_requested_environment(): void
    {
        $capsule = new Capsule;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $db = $capsule->getConnection();
        $db->statement('create table x_api_merchants (id integer primary key, merchant_number text)');
        $db->statement('create table x_api_machines (id integer primary key, merchant_id integer, device_no text, environment text, status text, partner_client_id text)');
        $db->statement('create table x_api_products (id integer primary key, machine_id integer, product_id text, name text, amount_minor integer, is_active integer)');
        $db->table('x_api_merchants')->insert(['id' => 1, 'merchant_number' => 'merchant']);
        $db->table('x_api_machines')->insert(['id' => 1, 'merchant_id' => 1, 'device_no' => 'machine', 'environment' => 'test', 'status' => 'active', 'partner_client_id' => 'client']);
        $db->table('x_api_products')->insert(['id' => 1, 'machine_id' => 1, 'product_id' => 'coffee', 'name' => 'Latte', 'amount_minor' => 12500, 'is_active' => true]);
        $registry = new DatabaseMachineRegistry($db);
        self::assertSame(12500, $registry->findProduct('test', 'machine', 'coffee')?->amountMinor);
        self::assertNull($registry->findProduct('production', 'machine', 'coffee'));
        $db->table('x_api_products')->update(['is_active' => false]);
        self::assertNull($registry->findProduct('test', 'machine', 'coffee'));
        self::assertSame('client', $registry->findActive('test', 'machine')?->partnerClientId);
        self::assertNull($registry->findActive('production', 'machine'));
        $db->table('x_api_machines')->update(['status' => 'disabled']);
        self::assertNull($registry->findActive('test', 'machine'));
    }
}
