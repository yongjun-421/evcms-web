<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('bookmarks', function (Blueprint $table) {
            $table->unsignedBigInteger('station_id')->nullable()->change();
            $table->uuid('ocpi_location_id')->nullable();
            $table->json('partner_snapshot')->nullable();
            $table->unique(['member_id', 'ocpi_location_id']);
        });
    }
    public function down(): void {
        if (DB::table('bookmarks')->whereNotNull('ocpi_location_id')->exists()) throw new RuntimeException('Keep partner bookmarks before removing this schema.');
        Schema::table('bookmarks', function (Blueprint $table) {
            $table->dropUnique(['member_id', 'ocpi_location_id']);
            $table->dropColumn(['ocpi_location_id', 'partner_snapshot']);
            $table->unsignedBigInteger('station_id')->nullable(false)->change();
        });
    }
};
