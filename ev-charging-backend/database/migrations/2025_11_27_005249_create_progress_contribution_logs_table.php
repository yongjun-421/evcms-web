<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_contribution_logs', function (Blueprint $table) {
            $table->id();

            // Link to the parent tracker
            $table->foreignId('user_progress_tracker_id')->constrained('user_progress_trackers')->cascadeOnDelete();

            // Event Time
            $table->timestamp('event_timestamp');

            // --- The Source (What contributed?) ---
            // Explicit foreign keys. Only one will be populated per row.
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();

            // Assuming you have a 'charging_sessions' table
            $table->foreignId('charging_session_id')->nullable()->constrained('charging_sessions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_contribution_logs');
    }
};
