<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('missed_charging_turns', function (Blueprint $table) {
            $table->unsignedBigInteger('ticket_id')->primary();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('station');
            $table->string('bay');
            $table->boolean('passed_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('missed_charging_turns');
    }
};
