<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('chargers', function (Blueprint $table) {
            // Only add columns if they don't exist yet
            if (!Schema::hasColumn('chargers', 'ambient_temp')) {
                // SENSORS
                $table->float('ambient_temp')->default(25.0);
                $table->float('avg_peak_temp')->default(35.0);
                $table->float('voltage_instability')->default(0.01);
                $table->float('error_rate')->default(0.0);
                $table->float('sessions_today')->default(10.0);

                // HISTORY
                $table->float('avg_peak_temp_roll_mean_14d')->default(35.0);
                $table->float('voltage_instability_roll_mean_14d')->default(0.01);
                $table->float('error_rate_roll_mean_14d')->default(0.0);
                $table->float('sessions_today_roll_mean_14d')->default(10.0);
            }
        });
    }

    public function down()
    {
        Schema::table('chargers', function (Blueprint $table) {
            $table->dropColumn([
                'ambient_temp', 'avg_peak_temp', 'voltage_instability', 'error_rate', 'sessions_today',
                'avg_peak_temp_roll_mean_14d', 'voltage_instability_roll_mean_14d', 'error_rate_roll_mean_14d', 'sessions_today_roll_mean_14d'
            ]);
        });
    }
};
