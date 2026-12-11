<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();

            // Reward Link
            // Which voucher to give?
            $table->foreignId('reward_voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();

            // Basic Info
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('draft'); // active, inactive, draft

            $table->string('program_type');    // 'personal', 'referral'

            // Validity
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();

            // Trigger Logic
            // Personal: 'ON_REGISTRATION', 'ON_FIRST_CHARGE', 'ON_X_CHARGES'
            // Referral: 'ON_REFERRED_USER_REGISTRATION', 'ON_X_REGISTRATIONS', 'ON_REFERRED_USER_FIRST_CHARGE', 'ON_X_REFERRAL_CHARGES'
            $table->string('condition_type');

            // Condition Parameters (Nullable based on type)
            $table->integer('sessions_required')->nullable(); // For ON_X_CHARGES
            $table->integer('users_required')->nullable();    // For ON_X_REFERRALS

            // Reward Target
            // 'target_user', 'referrer', 'both'
            $table->string('reward_issued_to')->default('target_user');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
