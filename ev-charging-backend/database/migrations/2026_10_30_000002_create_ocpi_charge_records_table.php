<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('ocpi_charging_sessions', fn (Blueprint $t) => $t->json('pricing_snapshot')->nullable());
        Schema::create('ocpi_charge_records', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('ocpi_charging_session_id')->unique()->constrained('ocpi_charging_sessions');
            $t->foreignId('ocpi_partner_id')->constrained('ocpi_partners');
            $t->string('external_id', 39);
            $t->json('payload'); $t->json('breakdown'); $t->string('payload_hash', 64); $t->timestampsTz();
            $t->unique(['ocpi_partner_id', 'external_id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('ocpi_charge_records');
        Schema::table('ocpi_charging_sessions', fn (Blueprint $t) => $t->dropColumn('pricing_snapshot'));
    }
};
