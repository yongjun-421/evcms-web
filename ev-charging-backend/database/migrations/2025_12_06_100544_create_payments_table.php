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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');

            $table->decimal('amount', 10, 2);
            $table->string('currency')->default('MYR');

            $table->string('payment_method');
            $table->string('transaction_id')->nullable()->index(); // Stripe PaymentIntent ID
            $table->string('payment_method_id')->nullable(); // Stripe Card ID (pm_xxx)

            $table->string('status')->default('pending');  // Status: 'pending', 'succeeded', 'failed', 'refunded'
            $table->nullableMorphs('payable');
            $table->text('description')->nullable();
            $table->json('metadata')->nullable(); // Store voucher info, discount breakdown here
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
