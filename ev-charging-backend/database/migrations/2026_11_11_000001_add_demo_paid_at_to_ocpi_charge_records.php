<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ocpi_charge_records', fn (Blueprint $table) => $table->timestampTz('demo_paid_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('ocpi_charge_records', fn (Blueprint $table) => $table->dropColumn('demo_paid_at'));
    }
};
