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
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            //need unqiue for email?
            $table->string('email')->unique();
            $table->string('phone_no');
            $table->string('password_hash');
            $table->string('refer_code')->nullable()->unique();
            $table->string('status');
            $table->foreignId('referrer_id')
                ->nullable()
                ->after('refer_code')
                ->constrained('members')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
