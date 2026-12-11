<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_eligibilities', function (Blueprint $table) {
            $table->id();

            // --- 1. The Parent (Who owns this rule?) ---
            // Either a Voucher OR a Template will own this record.
            // Use separate nullable foreign keys instead of morphs for clarity.
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('voucher_template_id')->nullable()->constrained('voucher_templates')->cascadeOnDelete();

            // --- 2. The Target (Who is this rule for?) ---
            // Only ONE of these three will be filled per row. The others will be null.
            $table->foreignId('membership_tier_id')->nullable()->constrained('membership_tiers')->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->nullable()->constrained('membership_plans')->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->cascadeOnDelete();

            // No timestamps needed for this pivot-like table
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_eligibilities');
    }
};
