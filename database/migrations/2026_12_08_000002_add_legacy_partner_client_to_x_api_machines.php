<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('x_api_machines', function (Blueprint $table): void {
            $table->string('legacy_partner_client_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('x_api_machines', function (Blueprint $table): void {
            $table->dropColumn('legacy_partner_client_id');
        });
    }
};
