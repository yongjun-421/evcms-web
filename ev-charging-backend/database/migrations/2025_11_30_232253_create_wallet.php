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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('cascade');
            $table->decimal('balance', 10, 2)->default(0.00);
            $table->string('currency')->default('MYR');
            $table->string('pin_code')->nullable();
            $table->string('status')->default('active'); // active, inactive, frozen
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('wallets')->onDelete('cascade');

            // Type of transaction
            // Enum: 'deposit', 'payment', 'refund', 'withdrawal', 'adjustment'
            $table->string('type');

            // Amount: Positive for deposit/refund, Negative for payment/withdrawal
            $table->decimal('amount', 10, 2);

            // Snapshot of balance before and after (Crucial for auditing)
            $table->decimal('balance_before', 10, 2);
            $table->decimal('balance_after', 10, 2);

            // Description for the user (e.g. "Top up via Stripe", "Charging Session #123")
            $table->string('description');

            // Status of this specific transaction
            // Enum: 'pending', 'confirmed', 'failed', 'cancelled'
            $table->string('status')->default('pending');

            // Polymorphic Relations (Linking to other tables)
            // Example: reference_type = 'App\Models\ChargingSession', reference_id = 5
            // Example: reference_type = 'StripePayment', reference_id = 'pi_3Mtw...'
            $table->nullableMorphs('reference');

            // Or simple external reference string if you prefer simple linking
            $table->string('external_reference')->nullable();

            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }
};
