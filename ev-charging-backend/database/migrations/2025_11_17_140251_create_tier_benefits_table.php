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
        Schema::create('tier_benefits', function (Blueprint $table) {
            $table->id();
            // Create a foreign key referencing the 'id' on the 'membership_tiers' table.
            // `constrained()` automatically infers the table and column names.
            // `onDelete('cascade')` means if a tier is deleted, all its related benefits are also deleted.
            $table->foreignId('membership_tier_id')->constrained('membership_tiers')->onDelete('cascade');

            $table->string('benefit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tier_benefits');
    }
};
