<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_claims', function (Blueprint $table) {
            $table->id();

            // Relationships
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();

            // Status & Dates
            // 'claimed': User holds the voucher.
            // 'redeemed': User successfully used the voucher.
            $table->string('status')->default('claimed');

            $table->timestamp('claimed_at');
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('expiry_date');

            // --- SNAPSHOT FIELDS (Immutable History) ---
            // Duplicate the voucher details here to preserve history even if the original voucher is edited/deleted.
            $table->string('claimed_voucher_code');
            $table->string('claimed_voucher_name');

 
            $table->text('claimed_description')->nullable();
            $table->text('claimed_terms')->nullable();

            $table->string('claimed_claim_type'); // Free/Points/Automatic

            // Discount Snapshot
            $table->string('claimed_discount_type'); // Fixed/Percentage
            $table->decimal('claimed_discount_value', 10, 2);
            $table->decimal('claimed_min_spend', 10, 2)->default(0);
            $table->decimal('claimed_discount_cap', 10, 2)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_claims');
    }
};
