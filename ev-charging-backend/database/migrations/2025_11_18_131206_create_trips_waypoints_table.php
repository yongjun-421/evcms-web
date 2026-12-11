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
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');
            $table->foreignId('vehicles_id')->constrained('vehicles')->onDelete('cascade');
            $table->decimal('start_battery_percent');
            $table->decimal('end_battery_percent');
            $table->decimal('estimated_cost');
            $table->decimal('total_distance');
            $table->timestamps();
        });
        Schema::create('waypoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->onDelete('cascade');
            $table->foreignId('station_id')->constrained('stations')->nullable();
            $table->integer('sequence_order');
            $table->string('name');
            $table->decimal('latitude');
            $table->decimal('longitude');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trips');

        Schema::dropIfExists('waypoints');
    }
};
