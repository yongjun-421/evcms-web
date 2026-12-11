<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Make station_id nullable in chargers table to allow OCPP chargers
     * to be created automatically without station assignment.
     * Admins can assign chargers to stations later.
     */
    public function up(): void
    {
        Schema::table('chargers', function (Blueprint $table) {
            // Drop the existing foreign key constraint
            $table->dropForeign(['station_id']);
            
            // Make station_id nullable
            $table->integer('station_id')->unsigned()->nullable()->change();
            
            // Re-add the foreign key constraint with nullable support
            $table->foreign('station_id')
                  ->references('id')
                  ->on('stations')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chargers', function (Blueprint $table) {
            // Drop the foreign key
            $table->dropForeign(['station_id']);
            
            // Make station_id not nullable again
            $table->integer('station_id')->unsigned()->nullable(false)->change();
            
            // Re-add the original foreign key constraint
            $table->foreign('station_id')
                  ->references('id')
                  ->on('stations')
                  ->onDelete('cascade');
        });
    }
};
