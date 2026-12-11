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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->json('data');
            $table->string('status', 20);
            $table->string('priority', 20);
            $table->timestamp('created_at');
            $table->timestamp('scheduled_at')->nullable();
            $table->foreignId('created_by')->constrained('admins')->onDelete('cascade');
            
            // Indexes for performance
            $table->index('status');
            $table->index('scheduled_at');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
