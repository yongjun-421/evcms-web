<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_progress_trackers', function (Blueprint $table) {
            $table->id();

            // Who is this tracker for?
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            // Which program is being tracked?
            $table->foreignId('program_id')->constrained('programs')->cascadeOnDelete();

            // State
            $table->integer('progress_count')->default(0); // e.g., 2
            $table->integer('target_count'); // e.g., 5 (Copied from Program for easy access)

            // Status: 'in_progress', 'completed', 'rewarded'
            $table->string('status')->default('in_progress');

            $table->timestamps();

            // Ensure one tracker per active program per user (Unique Constraint)
            $table->unique(['member_id', 'program_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_progress_trackers');
    }
};
