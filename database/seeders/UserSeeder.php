<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Akun demo. Semua password: "password" (di-hash otomatis oleh cast model). */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Rina Marketing', 'email' => 'marketing@dml.test', 'roles' => [UserRole::Marketing]],
            ['name' => 'Budi Gudang', 'email' => 'gudang@dml.test', 'roles' => [UserRole::Gudang]],
            // Multi-peran: satu orang memegang Marketing sekaligus Gudang.
            ['name' => 'Sari Supervisor', 'email' => 'supervisor@dml.test', 'roles' => [UserRole::Marketing, UserRole::Gudang]],
            ['name' => 'Member Demo', 'email' => 'member@dml.test', 'roles' => [UserRole::Member],
                'company' => 'PT Sepatu Nusantara Abadi', 'phone' => '081234567890'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew(['email' => $account['email']]);
            $user->fill(['name' => $account['name'], 'password' => 'password']);
            $user->forceFill(['company' => $account['company'] ?? null, 'phone' => $account['phone'] ?? null]);
            $user->email_verified_at = now();
            $user->save();
            $user->syncRoles(...$account['roles']);
        }
    }
}
