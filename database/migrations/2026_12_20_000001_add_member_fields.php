<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UC-07 Registrasi Member: data kontak member di tabel users,
 * dan LOI yang dikirim member yang sedang login ditautkan ke akunnya.
 * Hanya ADD COLUMN (aman untuk SQLite lama & MySQL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('company', 150)->nullable();
            $table->string('phone', 30)->nullable();
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['company', 'phone']);
        });
    }
};
