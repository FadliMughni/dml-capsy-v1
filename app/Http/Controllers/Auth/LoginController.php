<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\ActiveRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * UC-07 & PBI 14 — satu halaman Login untuk semua akun.
 * Peran akun menentukan tujuan: member → Member Portal, staf → Backoffice.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('pages.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = $request->user();

        if (! $user->isMember() && ! $user->canAccessBackoffice()) {
            return $this->reject($request, __('Akun ini belum memiliki hak akses. Silakan hubungi Tim Marketing.'));
        }

        // Member yang dinonaktifkan Marketing (FR-25).
        if (! $user->is_active && ! $user->canAccessBackoffice()) {
            return $this->reject($request, __('Akun member ini sedang dinonaktifkan. Silakan hubungi Tim Marketing.'));
        }

        $intended = $request->session()->pull('url.intended');
        $request->session()->regenerate();
        ActiveRole::forget();

        return redirect()->to($this->canOpen($user, $intended) ? $intended : $this->homeFor($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->logout($request);

        return redirect()->route('login')->with('success', __('Anda telah keluar.'));
    }

    /** Staf satu peran → dashboardnya; staf multi-peran → pilih peran dulu; member → pesanannya. */
    private function homeFor(User $user): string
    {
        if (! $user->canAccessBackoffice()) {
            return route('member.orders.index');
        }

        return $user->hasMultipleBackofficeRoles()
            ? route('backoffice.roles.choose')
            : route($user->backofficeRoles()->first()->dashboardRoute());
    }

    /** Halaman yang tadinya dituju hanya dipakai bila areanya sesuai dengan peran akun. */
    private function canOpen(User $user, ?string $url): bool
    {
        if (blank($url)) {
            return false;
        }

        $area = explode('/', ltrim((string) parse_url($url, PHP_URL_PATH), '/'))[0];

        return match ($area) {
            'backoffice' => $user->canAccessBackoffice(),
            'member' => $user->isMember(),
            default => true,
        };
    }

    private function reject(Request $request, string $message): RedirectResponse
    {
        $this->logout($request);

        // Redirect eksplisit: session sudah di-invalidate sehingga URL "back" tidak tersedia.
        return redirect()->route('login')->withErrors(['email' => $message])->onlyInput('email');
    }

    private function logout(Request $request): void
    {
        // Bahasa pilihan pengunjung tetap tersimpan di cookie.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
