<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_templates', function (Blueprint $table) {
            $table->id();

            // Basic Info
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('terms')->nullable(); // Terms and Conditions

            // Claim Logic
            // 'free', 'points', 'automatic'
            $table->string('claim_type');
            $table->integer('points_required')->nullable(); // Only for 'points' type

            // Discount Logic
            // 'fixed', 'percentage'
            $table->string('discount_type');
            $table->decimal('discount_value', 10, 2); // e.g., 10.00 (RM) or 15.00 (%)
            $table->decimal('min_spend', 10, 2)->default(0);
            $table->decimal('discount_cap', 10, 2)->nullable(); // Only for 'percentage' type

            // Usage Limits (Blueprint)
            $table->integer('usage_limit_per_user')->default(1);
            $table->integer('valid_days_after_claim')->nullable(); // e.g., Valid for 30 days after claiming

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_templates');
    }
};
