<?php

declare(strict_types=1);

require_once __DIR__.'/../src/Registry/ImportLegacyRegistry.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use LBHurtado\XApi\Registry\ImportLegacyRegistry;
use PHPUnit\Framework\TestCase;

final class ImportLegacyRegistryTest extends TestCase
{
    public function test_dry_run_then_import_preserves_source_and_rejects_a_second_import(): void
    {
        $capsule = new Capsule;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $db = $capsule->getConnection();
        $schemas = [
            'create table organizations (id integer primary key, name text, merchant_number text, created_at text, updated_at text)',
            'create table machines (id integer primary key, organization_id integer, device_no text, environment text, name text, status text, x_change_partner_api_client_id text, firmware_version text, location text, last_seen_at text, created_at text, updated_at text)',
            'create table products (id integer primary key, machine_id integer, product_id text, name text, amount_centavos integer, is_active integer, created_at text, updated_at text)',
            'create table x_api_merchants (id integer primary key, name text, merchant_number text, created_at text, updated_at text)',
            'create table x_api_machines (id integer primary key, merchant_id integer, device_no text, environment text, name text, status text, partner_client_id text, legacy_partner_client_id text, firmware_version text, location text, last_seen_at text, created_at text, updated_at text)',
            'create table x_api_products (id integer primary key, machine_id integer, product_id text, name text, amount_minor integer, is_active integer, created_at text, updated_at text)',
        ];
        foreach ($schemas as $schema) {
            $db->statement($schema);
        }
        $db->table('organizations')->insert(['id' => 5, 'name' => 'Merchant', 'merchant_number' => 'M1']);
        $db->table('machines')->insert(['id' => 7, 'organization_id' => 5, 'device_no' => 'D1', 'environment' => 'test', 'name' => 'Machine', 'status' => 'active', 'x_change_partner_api_client_id' => '42']);
        $db->table('products')->insert(['id' => 9, 'machine_id' => 7, 'product_id' => 'P1', 'name' => 'Latte', 'amount_centavos' => 12500, 'is_active' => 1]);
        $import = new ImportLegacyRegistry($db);
        self::assertSame(['merchants' => 1, 'machines' => 1, 'products' => 1], $import->import($db));
        self::assertSame(0, $db->table('x_api_machines')->count());
        $import->import($db, false);
        self::assertSame(1, $db->table('machines')->count());
        self::assertNull($db->table('x_api_machines')->value('partner_client_id'));
        self::assertSame('42', $db->table('x_api_machines')->value('legacy_partner_client_id'));
        self::assertSame(12500, $db->table('x_api_products')->value('amount_minor'));
        $this->expectException(DomainException::class);
        $import->import($db, false);
    }
}
