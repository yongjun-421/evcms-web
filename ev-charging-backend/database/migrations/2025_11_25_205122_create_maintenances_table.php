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
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charger_id')->constrained('chargers')->onDelete('cascade');
            $table->string('performed_by', 50);
            $table->string('repair_type', 50);
            $table->string('description', 100);
            $table->decimal('cost', 10, 2);
            $table->enum('status', ['scheduled', 'in-progress', 'completed', 'overdue'])->default('scheduled');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->timestamps();
            
            // Add indexes for frequently queried fields
            $table->index('charger_id');
            $table->index('status');
            $table->index('start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenances');
    }
};
