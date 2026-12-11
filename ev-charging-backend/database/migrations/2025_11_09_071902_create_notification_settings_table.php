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
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id');
            $table->boolean('allow_all');
            $table->boolean('account_updates');
            $table->boolean('charging_updates');
            $table->boolean('charging_completed');
            $table->boolean('charging_interrupted');
            $table->boolean('reservation_confirmed');
            $table->boolean('reservation_reminder');
            $table->timestamps();
            $table->foreign('member_id')->references('id')->on('members');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
