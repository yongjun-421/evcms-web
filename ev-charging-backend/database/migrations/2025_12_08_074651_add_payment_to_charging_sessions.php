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
        Schema::table('charging_sessions', function (Blueprint $table) {
            //
             $table->string('payment_method')->nullable()->after('status'); 
             $table->string('payment_status')->default('pending')->after('payment_method');
               $table->string('stripe_payment_intent_id')->nullable()->after('payment_status');
                $table->decimal('discount_amount', 10, 2)->default(0.00)->after('cost');
                $table->decimal('net_cost', 10, 2)->nullable()->after('discount_amount');
                 $table->foreignId('voucher_claim_id')->nullable()->after('vehicle_id'); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('charging_sessions', function (Blueprint $table) {
            //
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'stripe_payment_intent_id',
                'discount_amount',
                'net_cost',
                'voucher_claim_id'
            ]);
        });
    }
};
