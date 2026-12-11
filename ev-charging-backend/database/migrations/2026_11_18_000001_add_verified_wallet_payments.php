<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('ocpi_charge_records', function (Blueprint $table) {
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments');
            $table->timestampTz('paid_at')->nullable();
        });
        Schema::create('wallet_top_ups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('member_id')->constrained('members');
            $table->unsignedInteger('amount_cents');
            $table->string('status')->default('pending');
            $table->string('stripe_intent_id')->nullable()->unique();
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments');
            $table->timestampTz('verified_at')->nullable();
            $table->timestampsTz();
            $table->index(['member_id', 'status']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('wallet_top_ups');
        Schema::table('ocpi_charge_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_id');
            $table->dropColumn('paid_at');
        });
    }
};
