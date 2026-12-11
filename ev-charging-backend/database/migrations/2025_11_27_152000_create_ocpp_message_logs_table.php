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
        Schema::create('ocpp_message_logs', function (Blueprint $table) {
            $table->id();
            $table->string('charge_point_id', 255);
            $table->string('direction', 20); // 'received' or 'sent'
            $table->string('message_type', 100);
            $table->jsonb('payload');
            $table->timestamp('created_at')->useCurrent();
            
            // Add indexes for faster lookups
            $table->index('charge_point_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ocpp_message_logs');
    }
};
