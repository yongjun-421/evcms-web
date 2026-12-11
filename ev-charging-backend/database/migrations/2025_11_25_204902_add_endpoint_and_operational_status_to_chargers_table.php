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
        Schema::table('chargers', function (Blueprint $table) {
            $table->string('endpoint')->nullable();
            $table->string('operational_status')->default('operational');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chargers', function (Blueprint $table) {
            $table->dropColumn(['endpoint', 'operational_status']);
        });
    }
};
