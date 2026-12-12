<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('x_api_machine_connections', function (Blueprint $table): void {
            $table->id();
            $table->string('owner_type');
            $table->string('owner_id');
            $table->string('name');
            $table->string('provider', 40);
            $table->string('environment', 24);
            $table->string('partner_client_id')->nullable();
            $table->foreignId('merchant_id')->nullable()->constrained('x_api_merchants');
            $table->string('profile')->nullable();
            $table->timestamps();
            $table->index(['owner_type', 'owner_id']);
        });

        Schema::table('x_api_machines', function (Blueprint $table): void {
            $table->foreignId('connection_id')->nullable()->constrained('x_api_machine_connections');
        });
    }

    public function down(): void
    {
        Schema::table('x_api_machines', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('connection_id');
        });

        Schema::dropIfExists('x_api_machine_connections');
    }
};
