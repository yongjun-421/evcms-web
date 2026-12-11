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
        Schema::create('ocpp_pending_commands', function (Blueprint $table) {
            $table->id();
            $table->string('charge_point_id')->index();
            $table->string('command'); // RequestStartTransaction, RequestStopTransaction, Reset
            $table->json('payload'); // Command parameters
            $table->string('message_id')->unique();
            $table->enum('status', ['pending', 'sent', 'completed', 'failed'])->default('pending');
            $table->text('response')->nullable(); // Response from charge point
            $table->text('error')->nullable(); // Error message if failed
            $table->timestamps();
            
            // Index for efficient polling
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ocpp_pending_commands');
    }
};
