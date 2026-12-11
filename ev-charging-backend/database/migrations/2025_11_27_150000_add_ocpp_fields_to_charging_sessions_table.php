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
        Schema::table('charging_sessions', function (Blueprint $table) {
            // OCPP 2.0.1 specific fields for charging sessions
            $table->integer('evse_id')->nullable()->after('transaction_id');
            $table->integer('connector_id')->nullable()->after('evse_id');
            $table->string('id_token', 255)->nullable()->after('connector_id');
            $table->decimal('charging_percentage', 5, 2)->nullable()->after('energy_consumed');
            $table->timestamp('estimated_completion_time')->nullable()->after('charging_percentage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('charging_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'evse_id',
                'connector_id',
                'id_token',
                'charging_percentage',
                'estimated_completion_time'
            ]);
        });
    }
};
