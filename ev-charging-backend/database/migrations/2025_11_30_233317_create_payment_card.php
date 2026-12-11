<?php

use Google\Service\AccessContextManager\Status;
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

        Schema::table('members', function (Blueprint $table) {
            $table->string('stripe_customer_id')->nullable()->index();
        });

        Schema::create('payment_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');

            $table->string('payment_method_id'); // The Stripe ID (pm_xxxx)
            $table->string('card_type');         // Visa, Mastercard
            $table->string('card_no');
            $table->integer('exp_month');
            $table->integer('exp_year');
            $table->string('fingerprint')->nullable()->index();
            $table->boolean('is_default')->nullable();
            $table->string('status');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_card');
    }
};
