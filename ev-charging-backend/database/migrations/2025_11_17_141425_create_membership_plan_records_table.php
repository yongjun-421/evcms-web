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
        Schema::create('membership_plan_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');
            $table->foreignId('membership_plan_id')->constrained('membership_plans')->onDelete('cascade');
            
            // Redundantly store key information at the time of purchase to create an immutable historical "snapshot".
            $table->string('plan_name');
            $table->decimal('price_paid', 10, 2);
            $table->decimal('point_rate', 5, 2);
            $table->decimal('extra_discount', 5, 2);
            $table->unsignedInteger('duration_in_days');

            $table->timestamp('start_date');
            $table->timestamp('end_date');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_plan_records');
    }
};
