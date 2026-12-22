<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Titik lokasi perusahaan di peta halaman Kontak (pin tepat di gudang/pabrik).
 * Hanya ADD COLUMN (aman untuk SQLite lama & MySQL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->decimal('map_latitude', 10, 7)->nullable();
            $table->decimal('map_longitude', 10, 7)->nullable();
        });

        // Profil yang sudah ada dan belum punya titik peta → titik resmi perusahaan.
        DB::table('company_profiles')->whereNull('maps_url')->update(['maps_url' => 'https://maps.app.goo.gl/4jdvmgR6J7x3YQPj9']);
        DB::table('company_profiles')->whereNull('map_latitude')->update(['map_latitude' => -6.2190922, 'map_longitude' => 106.5669976]);
    }

    public function down(): void
    {
        Schema::table('company_profiles', function (Blueprint $table) {
            $table->dropColumn(['map_latitude', 'map_longitude']);
        });
    }
};
