<?php

namespace App\Http\Controllers\Member;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backoffice\LoginRequest;
use App\Http\Requests\Member\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** UC-07 — Registrasi dan Login Member. */
class AuthController extends Controller
{
    /** Halaman Member Portal: form login (member yang sudah login langsung ke pesanannya). */
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->user()?->isMember()) {
            return redirect()->route('member.orders.index');
        }

        return view('member.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if (! $request->user()->isMember()) {
            $this->logout($request);

            return redirect()->route('member.portal')
                ->withErrors(['email' => 'Akun ini adalah akun staf, bukan akun member. Staf silakan masuk lewat halaman Login Staf.'])
                ->onlyInput('email');
        }

        if (! $request->user()->is_active) {
            $this->logout($request);

            return redirect()->route('member.portal')
                ->withErrors(['email' => 'Akun member ini sedang dinonaktifkan. Silakan hubungi Tim Marketing.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('member.orders.index'))
            ->with('success', 'Selamat datang kembali, '.$request->user()->name.'.');
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if ($request->user()?->isMember()) {
            return redirect()->route('member.orders.index');
        }

        return view('member.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['name']),
                'company' => filled($data['company'] ?? null) ? trim($data['company']) : null,
                'phone' => trim($data['phone']),
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
            ]);

            return $user->assignRole(UserRole::Member);
        });

        // Pengguna lain (mis. staf) yang masih login di browser ini dikeluarkan dulu.
        Auth::guard('web')->logout();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('member.orders.index')
            ->with('success', 'Akun member berhasil dibuat. Selamat datang, '.$user->name.'!');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->logout($request);

        return redirect()->route('member.portal')->with('success', 'Anda telah keluar dari Member Portal.');
    }

    private function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
