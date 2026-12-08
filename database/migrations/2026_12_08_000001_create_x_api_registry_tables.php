<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('x_api_merchants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('merchant_number')->unique();
            $table->timestamps();
        });
        Schema::create('x_api_machines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained('x_api_merchants');
            $table->string('device_no');
            $table->string('environment');
            $table->string('name');
            $table->string('status')->default('active');
            $table->string('partner_client_id')->nullable();
            $table->string('firmware_version')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['environment', 'device_no']);
        });
        Schema::create('x_api_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('machine_id')->constrained('x_api_machines');
            $table->string('product_id');
            $table->string('name');
            $table->unsignedBigInteger('amount_minor');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['machine_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('x_api_products');
        Schema::dropIfExists('x_api_machines');
        Schema::dropIfExists('x_api_merchants');
    }
};
