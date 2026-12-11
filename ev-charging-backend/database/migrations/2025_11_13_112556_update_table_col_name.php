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
        //
        Schema::table('bookmarks', function (Blueprint $table) {
            $table->renameColumn('user_id', 'member_id');
        });

        // Rename the column in the 'reviews' table
        Schema::table('reviews', function (Blueprint $table) {
            $table->renameColumn('user_id', 'member_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
