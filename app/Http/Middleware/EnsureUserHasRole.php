<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\ActiveRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian: ->middleware('role:marketing') atau 'role:marketing,gudang'.
 * Pengguna yang sudah login tetapi perannya tidak sesuai mendapat 403.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route($request->is('member', 'member/*') ? 'member.portal' : 'backoffice.login'));
        }

        $allowed = array_map(fn (string $role) => UserRole::from($role), $roles);

        // Staf yang membuka Member Portal diarahkan ke halaman portal (berisi penjelasan & tombol keluar).
        if (! $user->hasRole(...$allowed) && $allowed === [UserRole::Member]) {
            return redirect()->route('member.portal');
        }

        // Member yang dinonaktifkan Marketing (FR-25) langsung dikeluarkan.
        if ($allowed === [UserRole::Member] && ! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();

            return redirect()->route('member.portal')->withErrors(['email' => 'Akun member ini sedang dinonaktifkan. Silakan hubungi Tim Marketing.']);
        }

        abort_unless($user->hasRole(...$allowed), 403, 'Anda tidak memiliki hak akses ke halaman ini.');

        // Pengguna multi-peran: halaman khusus satu peran (mis. /gudang/...) menjadikan peran itu aktif,
        // sehingga menu & label header selalu sesuai halaman yang sedang dibuka.
        if (count($allowed) === 1 && $allowed[0]->canAccessBackoffice() && $user->hasMultipleBackofficeRoles()) {
            ActiveRole::set($allowed[0]);
        }

        return $next($request);
    }
}
