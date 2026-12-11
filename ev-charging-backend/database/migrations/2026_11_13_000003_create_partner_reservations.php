<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('ocpi_reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->uuid('location_id');
            $table->string('evse_uid',36);
            $table->char('connector_key',64);
            $table->timestampTz('starts_at'); $table->timestampTz('ends_at');
            $table->string('status')->default('scheduled');
            $table->json('snapshot'); $table->timestampsTz();
            $table->index(['location_id','evse_uid','starts_at']);
            $table->index(['member_id','starts_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('ocpi_reservations'); }
};
