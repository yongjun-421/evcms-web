<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add indexes to stations table
        Schema::table('stations', function (Blueprint $table) {
            $table->index('name');
            $table->index('operator');
            $table->index('address');
        });

        // Add indexes to chargers table
        Schema::table('chargers', function (Blueprint $table) {
            $table->index('station_id');
            $table->index('operational_status');
        });

        // Add indexes to charging_sessions table
        Schema::table('charging_sessions', function (Blueprint $table) {
            $table->index('charger_id');
            $table->index('start_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes from stations table
        Schema::table('stations', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['operator']);
            $table->dropIndex(['address']);
        });

        // Drop indexes from chargers table
        Schema::table('chargers', function (Blueprint $table) {
            $table->dropIndex(['station_id']);
            $table->dropIndex(['operational_status']);
        });

        // Drop indexes from charging_sessions table
        Schema::table('charging_sessions', function (Blueprint $table) {
            $table->dropIndex(['charger_id']);
            $table->dropIndex(['start_time']);
        });
    }
};
