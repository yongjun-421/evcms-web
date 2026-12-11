<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        // Using DB::statement for advanced index types
        DB::statement('CREATE INDEX stations_name_address_gin_trgm_idx ON stations USING gin ((name || \' \' || address) gin_trgm_ops);');
    }

    public function down()
    {
        DB::statement('DROP INDEX IF EXISTS stations_name_address_gin_trgm_idx;');
    }
};
