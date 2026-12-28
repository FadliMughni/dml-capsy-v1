<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pengiriman luar negeri: jalur, alamat tujuan, dan data dokumen ekspor. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipment_mode', 20)->default('Dalam Negeri');
            $table->string('destination_country', 2)->nullable();
            $table->string('destination_city', 100)->nullable();
            $table->string('destination_postal_code', 20)->nullable();
            $table->string('destination_port', 100)->nullable();
            $table->boolean('address_needs_review')->default(false);
            $table->string('container_number', 50)->nullable();
            $table->date('estimated_arrival')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipment_mode', 'destination_country', 'destination_city', 'destination_postal_code',
                'destination_port', 'address_needs_review', 'container_number', 'estimated_arrival']);
        });
    }
};
