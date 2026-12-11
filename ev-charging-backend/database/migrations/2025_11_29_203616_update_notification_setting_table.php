<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_settings', function (Blueprint $table) {
            // Drop old columns
            $table->dropColumn([
                'charging_updates',
                'charging_completed',
                'reservation_confirmed',
                'reservation_reminder',
            ]);

            // Add new column
            $table->boolean('reservation_updates')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('notification_settings', function (Blueprint $table) {
            // Add back removed columns
            $table->boolean('charging_updates')->default(true);
            $table->boolean('charging_completed')->default(true);
            $table->boolean('reservation_confirmed')->default(true);
            $table->boolean('reservation_reminder')->default(true);

            // Drop the new column
            $table->dropColumn('reservation_updates');
        });
    }
};
