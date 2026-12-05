<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Peran aktif backoffice untuk pengguna multi-peran.
 *
 * Hak akses = gabungan SEMUA peran pengguna (lihat User::hasRole).
 * Peran aktif hanya menentukan tampilan: dashboard tujuan, menu samping, dan label di header.
 * Disimpan di session agar setiap tab/perangkat login bisa berbeda.
 */
final class ActiveRole
{
    public const SESSION_KEY = 'backoffice.active_role';

    /** Peran aktif yang valid, atau peran backoffice pertama bila belum dipilih. */
    public static function get(User $user): ?UserRole
    {
        $stored = UserRole::tryFrom((string) session(self::SESSION_KEY));
        $roles = $user->backofficeRoles();

        if ($stored && $roles->contains($stored)) {
            return $stored;
        }

        return $roles->first();
    }

    /** Sudah dipilih secara eksplisit (atau otomatis karena hanya punya satu peran)? */
    public static function isChosen(User $user): bool
    {
        $stored = UserRole::tryFrom((string) session(self::SESSION_KEY));

        return ($stored && $user->backofficeRoles()->contains($stored)) || ! $user->hasMultipleBackofficeRoles();
    }

    public static function set(UserRole $role): void
    {
        session([self::SESSION_KEY => $role->value]);
    }

    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
