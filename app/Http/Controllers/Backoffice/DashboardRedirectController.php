<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Support\ActiveRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardRedirectController extends Controller
{
    /**
     * Arahkan pengguna backoffice ke dashboard peran aktifnya.
     * Pengguna multi-peran yang belum memilih diarahkan ke halaman pilih peran.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Halaman ini hanya meneruskan; pesan (mis. dari Member Portal) dibawa ke halaman tujuan.
        $request->session()->reflash();

        if (! ActiveRole::isChosen($user)) {
            return redirect()->route('backoffice.roles.choose');
        }

        $route = ActiveRole::get($user)?->dashboardRoute();
        abort_if($route === null, 403, 'Anda tidak memiliki hak akses ke backoffice.');

        return redirect()->route($route);
    }
}
