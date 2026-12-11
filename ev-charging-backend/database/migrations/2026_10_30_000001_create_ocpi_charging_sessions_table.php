<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::create('ocpi_charging_sessions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('member_id')->constrained('members');
            $t->foreignId('ocpi_partner_id')->constrained('ocpi_partners');
            $t->foreignUuid('location_id')->constrained('ocpi_catalog_objects');
            $t->string('evse_uid', 36);
            $t->string('connector_id', 36);
            $t->string('evse_key', 64);
            $t->string('token_uid', 36);
            $t->string('external_session_id', 36)->nullable();
            $t->json('snapshot');
            $t->string('status', 24);
            $t->uuid('command_id')->unique();
            $t->string('command_type', 20);
            $t->string('command_result', 24)->nullable();
            $t->timestampTz('command_deadline')->nullable();
            $t->json('payload')->nullable();
            $t->timestampTz('synced_at')->nullable();
            $t->string('warning')->nullable();
            $t->timestampsTz();
            $t->unique(['ocpi_partner_id', 'external_session_id']);
        });
        DB::statement("CREATE UNIQUE INDEX ocpi_member_open_session ON ocpi_charging_sessions(member_id) WHERE status NOT IN ('completed', 'failed')");
        DB::statement("CREATE UNIQUE INDEX ocpi_evse_open_session ON ocpi_charging_sessions(evse_key) WHERE status NOT IN ('completed', 'failed')");
    }
    public function down(): void { Schema::dropIfExists('ocpi_charging_sessions'); }
};

