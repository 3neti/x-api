<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use LBHurtado\XApi\Registry\MachineConnections;
use PHPUnit\Framework\TestCase;

final class MachineConnectionsTest extends TestCase
{
    public function test_first_device_requires_an_owner_scoped_commissioned_connection(): void
    {
        $capsule = new Manager;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $database = $capsule->getConnection();
        $database->statement('create table x_api_machine_connections (id integer primary key, owner_type text, owner_id text, name text, provider text, environment text, partner_client_id text, merchant_id integer, profile text, created_at text, updated_at text)');
        $database->statement('create table x_api_machines (id integer primary key, connection_id integer, merchant_id integer, partner_client_id text, environment text, device_no text, name text, status text, created_at text, updated_at text, unique(environment, device_no))');
        $connections = new MachineConnections($database);

        $id = $connections->create('user', '1', 'Coffee', 'jetinno', 'test');
        self::assertCount(1, $connections->forOwner('user', '1'));
        self::assertCount(0, $connections->forOwner('user', '2'));
        self::assertFalse($connections->addDevice('user', '1', $id, 'client', 'profile', '51142', 'Lobby'));
        self::assertFalse($connections->commission('user', '2', $id, 'client', 1, 'profile'));
        self::assertTrue($connections->commission('user', '1', $id, 'client', 1, 'profile'));
        self::assertFalse($connections->commission('user', '1', $id, 'another-client', 2, 'other-profile'));
        self::assertFalse($connections->addDevice('user', '2', $id, 'client', 'profile', '51142', 'Lobby'));
        self::assertFalse($connections->addDevice('user', '1', $id, 'client', 'other-profile', '51142', 'Lobby'));
        self::assertTrue($connections->addDevice('user', '1', $id, 'client', 'profile', '51142', 'Lobby'));
        self::assertFalse($connections->addDevice('user', '1', $id, 'client', 'profile', '51142', 'Duplicate'));
        self::assertTrue($connections->addDevice('user', '1', $id, 'client', 'profile', '51143', 'Replacement'));
        self::assertSame(2, $database->table('x_api_machines')->where('status', 'active')->count());
    }

    public function test_adoption_preserves_original_registry_bindings_and_can_be_replayed(): void
    {
        $capsule = new Manager;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $database = $capsule->getConnection();
        $database->statement('create table x_api_machine_connections (id integer primary key, owner_type text, owner_id text, name text, provider text, environment text, partner_client_id text, merchant_id integer, profile text, created_at text, updated_at text)');
        $database->statement('create table x_api_machines (id integer primary key, connection_id integer, merchant_id integer, partner_client_id text, environment text, device_no text, status text)');
        $database->table('x_api_machines')->insert([
            ['id' => 1, 'merchant_id' => 1, 'partner_client_id' => 'client', 'environment' => 'test', 'device_no' => 'A', 'status' => 'active'],
            ['id' => 2, 'merchant_id' => 2, 'partner_client_id' => 'client', 'environment' => 'test', 'device_no' => 'B', 'status' => 'disabled'],
            ['id' => 3, 'merchant_id' => 2, 'partner_client_id' => 'other', 'environment' => 'test', 'device_no' => 'C', 'status' => 'active'],
        ]);
        $connections = new MachineConnections($database);

        $connections->adoptLegacyDevices('user', '1', 'client', 'jetinno', 'test', 'profile', 'Coffee');
        $connections->adoptLegacyDevices('user', '1', 'client', 'jetinno', 'test', 'profile', 'Coffee');

        self::assertCount(2, $connections->forOwner('user', '1'));
        $devices = $database->table('x_api_machines')->orderBy('id')->get();
        self::assertNotNull($devices[0]->connection_id);
        self::assertNotSame($devices[0]->connection_id, $devices[1]->connection_id);
        self::assertSame('disabled', $devices[1]->status);
        self::assertSame('client', $devices[1]->partner_client_id);
        self::assertNull($devices[2]->connection_id);
    }
}
