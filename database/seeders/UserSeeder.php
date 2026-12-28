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
            // Semua member adalah pembeli luar negeri (fiktif): Vietnam dan Jerman.
            ['name' => 'Member Demo', 'email' => 'member@dml.test', 'roles' => [UserRole::Member],
                'company' => 'Contoh Footwear Co., Ltd.', 'phone' => '+84 90 123 4567'],
            ['name' => 'Buyer Demo', 'email' => 'buyer@dml.test', 'roles' => [UserRole::Member],
                'company' => 'Contoh Import GmbH', 'phone' => '+49 151 23456789'],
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
