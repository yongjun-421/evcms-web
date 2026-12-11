<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('waypoints', function (Blueprint $table) {
            // We use change() to modify the existing column
            $table->foreignId('station_id')->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('waypoints', function (Blueprint $table) {
            // Revert back to not null if needed
            $table->foreignId('station_id')->nullable(false)->change();
        });
    }
};
