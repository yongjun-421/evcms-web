<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->decimal('total_distance')->nullable()->change();
            $table->decimal('driving_time')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('trips')->whereNull('total_distance')->orWhereNull('driving_time')->exists()) {
            throw new RuntimeException('Cannot require saved route metrics while trips contain uncached estimates.');
        }
        Schema::table('trips', function (Blueprint $table) {
            $table->decimal('total_distance')->nullable(false)->change();
            $table->decimal('driving_time')->nullable(false)->change();
        });
    }
};
