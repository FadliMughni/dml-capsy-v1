<?php

namespace App\Http\Controllers\Member;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** UC-07 — Registrasi Member (login ada di Auth\LoginController). */
class AuthController extends Controller
{
    /** Alamat utama Member Portal: member → pesanannya, tamu → halaman Login, staf → Backoffice. */
    public function portal(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        return $user->isMember()
            ? redirect()->route('member.orders.index')
            : redirect()->route('backoffice.home')->with('error', 'Member Portal hanya untuk akun member. Anda sedang masuk sebagai staf.');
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
            ->with('success', __('Akun member berhasil dibuat. Selamat datang, :name!', ['name' => $user->name]));
    }
}
