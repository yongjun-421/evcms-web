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
            // Add this column to track the Simulator's ID
            $table->string('transaction_id')->nullable()->index(); 

            // Make these nullable if they aren't already, 
            // because the simulator won't send a member_id
            $table->unsignedBigInteger('member_id')->nullable()->change();
            $table->unsignedBigInteger('charger_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('charging_sessions', function (Blueprint $table) {
            //
        });
    }
};
