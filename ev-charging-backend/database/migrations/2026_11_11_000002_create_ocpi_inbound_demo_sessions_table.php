<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ocpi_inbound_demo_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('ocpi_partner_id')->constrained('ocpi_partners');
            $table->string('authorization_reference', 36);
            $table->json('cdr_token');
            $table->string('location_id', 36);
            $table->string('evse_uid', 36);
            $table->string('connector_id', 36);
            $table->string('status', 16);
            $table->timestampTz('started_at');
            $table->unique(['ocpi_partner_id', 'authorization_reference'], 'inbound_demo_authorization_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocpi_inbound_demo_sessions');
    }
};
