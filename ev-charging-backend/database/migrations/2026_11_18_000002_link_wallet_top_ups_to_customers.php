<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('wallet_top_ups', fn (Blueprint $table) => $table->string('stripe_customer_id')->nullable());
    }
    public function down(): void {
        Schema::table('wallet_top_ups', fn (Blueprint $table) => $table->dropColumn('stripe_customer_id'));
    }
};
