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
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();

            $table->unsignedInteger('duration_value');
            $table->string('duration_unit'); // e.g., 'day', 'month', 'year'
            $table->unsignedInteger('duration_in_days'); 

            $table->decimal('point_rate', 5, 2)->default(1.0);
            $table->decimal('extra_discount', 5, 2)->default(0);
            $table->decimal('price', 10, 2);
            $table->string('status')->default('active');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_plans');
    }
};
