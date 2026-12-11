<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ocpi_partners', function (Blueprint $table) {
            $table->boolean('is_simulated')->default(false);
            $table->timestampTz('catalog_synced_at')->nullable();
            $table->string('catalog_error')->nullable();
        });
        Schema::create('ocpi_catalog_objects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('ocpi_partner_id')->constrained('ocpi_partners');
            $table->string('kind', 16);
            $table->string('external_id', 36);
            $table->string('country_code', 2);
            $table->string('party_id', 3);
            $table->json('payload');
            $table->boolean('present')->default(true);
            $table->timestampTz('source_updated_at');
            $table->timestampsTz();
            $table->unique(['ocpi_partner_id', 'kind', 'country_code', 'party_id', 'external_id'], 'ocpi_catalog_identity');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('ocpi_catalog_objects');
        Schema::table('ocpi_partners', fn (Blueprint $table) => $table->dropColumn(['is_simulated', 'catalog_synced_at', 'catalog_error']));
    }
};
