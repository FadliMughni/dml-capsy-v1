<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyesuaian dengan laporan Capstone (Tabel 2 Alur Status, FR-19, FR-21, FR-25, FR-29, FR-32).
 * Hanya ADD COLUMN / CREATE TABLE (aman untuk SQLite lama & MySQL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // FR-19: pesanan indent bila bahan belum (seluruhnya) tersedia
            $table->boolean('is_indent')->default(false);
            $table->string('indent_estimate', 150)->nullable();

            // FR-20/FR-21: ketentuan pemenuhan & tagihan (dicatat Marketing setelah pesanan terkonfirmasi)
            $table->string('fulfillment_terms', 1000)->nullable();
            $table->string('payment_status', 30)->default('Belum Ditagihkan');
            $table->string('payment_terms', 1000)->nullable();
            $table->timestamp('invoice_issued_at')->nullable();

            // FR-22, FR-29: produksi / persiapan barang dan kesiapan oleh Gudang
            $table->timestamp('production_started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->unsignedBigInteger('ready_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
        });

        // FR-32: status sebelum & sesudah
        Schema::table('order_status_histories', function (Blueprint $table) {
            $table->string('from_status')->nullable();
        });

        Schema::create('inquiry_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained('inquiries')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('note', 1000)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });

        // FR-25: Marketing dapat menonaktifkan akun member
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_active'));
        Schema::dropIfExists('inquiry_status_histories');
        Schema::table('order_status_histories', fn (Blueprint $table) => $table->dropColumn('from_status'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn([
            'is_indent', 'indent_estimate', 'fulfillment_terms', 'payment_status', 'payment_terms', 'invoice_issued_at',
            'production_started_at', 'ready_at', 'ready_by', 'completed_at', 'cancelled_by',
        ]));
    }
};
