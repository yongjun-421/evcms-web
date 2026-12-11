<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ocpi_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('country_code', 2);
            $table->string('party_id', 3);
            $table->string('role');
            $table->string('status')->default('pending');
            $table->string('allowed_origin');
            $table->string('incoming_token_hash', 64)->nullable()->unique();
            $table->text('incoming_token')->nullable();
            $table->text('outgoing_token')->nullable();
            $table->timestampTz('bootstrap_expires_at')->nullable();
            $table->text('versions_url')->nullable();
            $table->json('endpoints')->nullable();
            $table->json('roles')->nullable();
            $table->timestampTz('connected_at')->nullable();
            $table->timestampsTz();
            $table->unique(['country_code', 'party_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocpi_partners');
    }
};
