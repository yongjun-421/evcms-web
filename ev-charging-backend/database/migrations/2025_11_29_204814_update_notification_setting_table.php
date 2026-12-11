<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_settings', function (Blueprint $table) {
            // If you already DROPPED the old charging_updates earlier, ignore this comment.

            // Rename charging_interrupted → charging_updates
            $table->renameColumn('charging_interrupted', 'charging_updates');
        });
    }

    public function down(): void
    {
        Schema::table('notification_settings', function (Blueprint $table) {
            // Reverse the rename
            $table->renameColumn('charging_updates', 'charging_interrupted');
        });
    }
};
