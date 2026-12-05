<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-peran: satu pengguna bisa memegang beberapa peran (mis. Marketing + Gudang).
 * Kolom lama users.role dipindahkan ke tabel user_roles lalu dihapus agar hanya ada satu sumber data peran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->index(); // member | marketing | gudang (App\Enums\UserRole)
            $table->timestamps();

            $table->unique(['user_id', 'role']);
        });

        $now = now();
        DB::table('users')->whereNotNull('role')->orderBy('id')->each(function ($user) use ($now) {
            DB::table('user_roles')->insert([
                'user_id' => $user->id,
                'role' => $user->role,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('member')->after('password')->index();
        });

        // Kembali ke satu peran: ambil peran backoffice pertama (marketing → gudang → member).
        foreach (['member', 'gudang', 'marketing'] as $role) {
            $userIds = DB::table('user_roles')->where('role', $role)->pluck('user_id');
            DB::table('users')->whereIn('id', $userIds)->update(['role' => $role]);
        }

        Schema::dropIfExists('user_roles');
    }
};
