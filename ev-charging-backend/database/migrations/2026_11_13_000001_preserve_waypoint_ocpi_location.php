<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Retain the saved identity even if a provider removes the location.
        Schema::table('waypoints', fn (Blueprint $table) => $table->uuid('ocpi_location_id')->nullable());
    }

    public function down(): void
    {
        Schema::table('waypoints', fn (Blueprint $table) => $table->dropColumn('ocpi_location_id'));
    }
};
