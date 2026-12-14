<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('charging_waitlist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete();
            $table->foreignUuid('location_id')->constrained('ocpi_catalog_objects')->cascadeOnDelete();
            $table->string('evse_uid', 36);
            $table->char('connector_key', 64);
            $table->char('evse_key', 64)->index();
            $table->timestampTz('expires_at')->nullable();
        });
        Schema::create('charging_budgets', function (Blueprint $table) {
            $table->foreignId('member_id')->primary()->constrained('members')->cascadeOnDelete();
            $table->unsignedInteger('limit_cents');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charging_budgets');
        Schema::dropIfExists('charging_waitlist');
    }
};
