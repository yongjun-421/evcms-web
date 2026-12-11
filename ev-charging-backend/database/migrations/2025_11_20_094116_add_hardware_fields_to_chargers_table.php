<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('chargers', function (Blueprint $table) {
            // 1. Add Station ID
            if (!Schema::hasColumn('chargers', 'station_id')) {
                $table->unsignedBigInteger('station_id')->nullable(); 
            }

            // 2. Add Connector Info
            if (!Schema::hasColumn('chargers', 'connector_type')) {
                $table->string('connector_type')->default('Type 2');
            }
            if (!Schema::hasColumn('chargers', 'power_output')) {
                $table->float('power_output')->default(22.0);
            }

            // 3. Add Fee
            if (!Schema::hasColumn('chargers', 'fee')) {
                $table->decimal('fee', 8, 2)->default(0.00);
            }
            
            // 4. last maintenance
            if (!Schema::hasColumn('chargers', 'last_maintenance')) {
                $table->timestamp('last_maintenance')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('chargers', function (Blueprint $table) {
            $table->dropColumn(['station_id', 'connector_type', 'power_output', 'fee', 'last_maintenance']);
        });
    }
};