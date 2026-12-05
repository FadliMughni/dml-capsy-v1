<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Terapkan bahasa pilihan pengunjung (session → cookie → bawaan Indonesia).
 * Backoffice (staf internal) selalu berbahasa Indonesia.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('backoffice', 'backoffice/*')) {
            app()->setLocale(Locales::DEFAULT);

            return $next($request);
        }

        $locale = $request->hasSession() ? $request->session()->get(Locales::SESSION_KEY) : null;

        if (! Locales::isSupported($locale)) {
            $locale = $request->cookie(Locales::COOKIE);
        }

        app()->setLocale(Locales::isSupported($locale) ? $locale : Locales::DEFAULT);

        return $next($request);
    }
}
