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
        Schema::create('ocpp_connections', function (Blueprint $table) {
            $table->id();
            $table->string('charge_point_id', 255)->unique();
            $table->string('status', 50)->default('disconnected');
            $table->timestamp('last_seen')->nullable();
            $table->timestamps();
            
            // Add index on charge_point_id for faster lookups
            $table->index('charge_point_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ocpp_connections');
    }
};
