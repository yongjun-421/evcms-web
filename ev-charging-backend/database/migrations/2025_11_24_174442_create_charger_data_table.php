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
        Schema::create('charger_data', function (Blueprint $table) {
            $table->id();
            
            // Link to Parent Charger
            $table->foreignId('charger_id')->constrained('chargers')->onDelete('cascade');
            
            // Sensor Data Points
            $table->decimal('voltage', 8, 2);        // e.g., 230.50
            $table->decimal('temperature', 8, 2);    // e.g., 45.20
            $table->decimal('ambient_temp', 8, 2)->nullable(); 
            $table->decimal('error_rate', 5, 4)->default(0); // e.g., 0.0500
            
            // We use created_at as the "Timestamp of Reading"
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('charger_data');
    }
};
