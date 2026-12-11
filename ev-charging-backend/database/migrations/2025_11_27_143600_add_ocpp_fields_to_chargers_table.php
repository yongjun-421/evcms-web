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
        Schema::table('chargers', function (Blueprint $table) {
            // OCPP 2.0.1 Integration Fields
            if (!Schema::hasColumn('chargers', 'charge_point_id')) {
                $table->string('charge_point_id', 255)->unique()->nullable()->index();
            }
            if (!Schema::hasColumn('chargers', 'model')) {
                $table->string('model', 255)->nullable();
            }
            if (!Schema::hasColumn('chargers', 'vendor')) {
                $table->string('vendor', 255)->nullable();
            }
            if (!Schema::hasColumn('chargers', 'firmware_version')) {
                $table->string('firmware_version', 255)->nullable();
            }
            if (!Schema::hasColumn('chargers', 'last_boot')) {
                $table->timestamp('last_boot')->nullable();
            }
            if (!Schema::hasColumn('chargers', 'last_seen')) {
                $table->timestamp('last_seen')->nullable();
            }
            if (!Schema::hasColumn('chargers', 'operational_status')) {
                $table->string('operational_status', 50)->default('operational');
            }
            if (!Schema::hasColumn('chargers', 'endpoint')) {
                $table->string('endpoint', 255)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chargers', function (Blueprint $table) {
            // Drop index if it exists
            if (Schema::hasColumn('chargers', 'charge_point_id')) {
                $table->dropIndex(['charge_point_id']);
            }
            
            // Drop columns if they exist
            $columnsToCheck = [
                'charge_point_id',
                'model',
                'vendor',
                'firmware_version',
                'last_boot',
                'last_seen',
                'operational_status',
                'endpoint'
            ];
            
            foreach ($columnsToCheck as $column) {
                if (Schema::hasColumn('chargers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
