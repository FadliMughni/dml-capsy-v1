<?php

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /** Ganti bahasa lalu kembali ke halaman sebelumnya. Pilihan diingat 1 tahun. */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(Locales::isSupported($locale), 404);

        $request->session()->put(Locales::SESSION_KEY, $locale);

        $back = url()->previous();
        $target = str_starts_with($back, url('/')) && ! str_contains($back, '/bahasa/') ? $back : route('home');

        return redirect()->to($target)->withCookie(cookie()->forever(Locales::COOKIE, $locale));
    }
}
