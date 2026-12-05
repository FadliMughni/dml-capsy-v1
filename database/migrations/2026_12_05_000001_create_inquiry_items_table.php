<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi UX (Letter of Interest): satu inquiry bisa berisi banyak produk.
 * Kolom produk lama di tabel `inquiries` tetap dipakai sebagai ringkasan
 * agar backoffice Sprint 2 (daftar, verifikasi Gudang, notifikasi) tetap berjalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained('inquiries')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 200);
            $table->boolean('is_custom')->default(false); // produk di luar katalog
            $table->unsignedInteger('quantity')->default(1);
            $table->string('unit', 30)->default('Pcs');
            $table->string('size', 150)->nullable();
            $table->string('variant', 150)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['inquiry_id', 'sort_order']);
        });

        // Kontak customer kini opsional (cukup lewat WhatsApp); ukuran per item.
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('phone')->nullable()->change();
            $table->string('size')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_items');
        // Kolom nullable dibiarkan: data LOI tanpa nama/telepon tidak bisa dikembalikan ke NOT NULL.
    }
};
