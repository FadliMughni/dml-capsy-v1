<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Harga awal ("Mulai dari …") di katalog, dalam sen USD per satuan bawaan produk. Kosong = harga ditanyakan ke Marketing.
 * Hanya ADD COLUMN (aman untuk SQLite lama & MySQL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('start_price')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('start_price');
        });
    }
};
