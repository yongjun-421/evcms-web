<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('trips', fn (Blueprint $table) => $table->decimal('estimated_cost')->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('trips')->whereNull('estimated_cost')->exists()) {
            throw new RuntimeException('Trips have unknown costs. Retain the nullable column to preserve those estimates.');
        }
        Schema::table('trips', fn (Blueprint $table) => $table->decimal('estimated_cost')->nullable(false)->change());
    }
};
