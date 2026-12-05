<?php

namespace App\Http\Controllers\Backoffice;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Support\ActiveRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pilih / ganti peran aktif untuk pengguna yang memegang lebih dari satu peran. */
class RoleController extends Controller
{
    public function choose(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasMultipleBackofficeRoles()) {
            return redirect()->route('backoffice.home');
        }

        return view('backoffice.auth.choose-role', [
            'roles' => $user->backofficeRoles(),
            'activeRole' => ActiveRole::isChosen($user) ? ActiveRole::get($user) : null,
        ]);
    }

    public function switch(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'role' => ['required', Rule::in($user->backofficeRoles()->map->value->all())],
        ], [
            'role.in' => 'Anda tidak memegang peran tersebut.',
        ]);

        $role = UserRole::from($data['role']);
        ActiveRole::set($role);

        return redirect()->route($role->dashboardRoute())
            ->with('success', "Anda sekarang bekerja sebagai {$role->label()}.");
    }
}
