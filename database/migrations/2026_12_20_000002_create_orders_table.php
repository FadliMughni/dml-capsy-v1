<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pesanan member (UC-08 s/d UC-12).
 * Alur: Marketing membuat pesanan (penawaran harga) dari LOI → member mengonfirmasi →
 * member mengunggah bukti bayar → Marketing memverifikasi → diproses → dikirim → diterima (Proof of Delivery).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // member pemilik pesanan
            $table->foreignId('inquiry_id')->nullable()->unique()->constrained('inquiries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // Marketing
            $table->string('status')->default('Menunggu Konfirmasi');

            // Penawaran (UC-08)
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->string('shipping_address', 500)->nullable();
            $table->text('terms')->nullable();
            $table->date('payment_due_date')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 1000)->nullable();

            // Pembayaran (UC-09)
            $table->string('payment_proof_path')->nullable();
            $table->string('payment_sender_name', 150)->nullable();
            $table->date('payment_transfer_date')->nullable();
            $table->timestamp('payment_uploaded_at')->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->foreignId('payment_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('payment_rejection_note', 1000)->nullable();

            // Pengiriman & Proof of Delivery (UC-10, UC-11)
            $table->string('courier', 100)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('pod_receiver_name', 150)->nullable();
            $table->string('pod_photo_path')->nullable();
            $table->string('pod_notes', 1000)->nullable();

            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name');
            $table->string('size', 150)->nullable();
            $table->string('variant', 150)->nullable();
            $table->unsignedInteger('quantity');
            $table->string('unit', 30)->default('Pcs');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('line_total');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Riwayat status untuk pemantauan pesanan (UC-10)
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('status');
            $table->string('note', 1000)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
