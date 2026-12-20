<?php

use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // Di hosting seperti Vercel, HTTPS diputus di proxy; percayai header X-Forwarded-*
        // agar URL yang dibuat Laravel memakai https (mencegah CSS/JS diblokir browser).
        $middleware->trustProxies(at: '*');

        // Bahasa website publik (ID/EN/中文/RU).
        $middleware->web(append: [SetLocale::class]);

        // Tamu yang membuka halaman berlogin: area member → login member, selain itu → login backoffice.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('member', 'member/*')
            ? route('member.portal')
            : route('backoffice.login'));

        // Pengguna yang sudah login dan membuka /backoffice/login diarahkan ke dashboard-nya.
        // Member (tanpa peran staf) diarahkan ke Member Portal.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user() && ! $request->user()->canAccessBackoffice()
            ? route('member.orders.index')
            : route('backoffice.home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Perubahan status yang tidak valid → kembali ke halaman sebelumnya dengan pesan error.
        $exceptions->render(function (InvalidStatusTransitionException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        });
    })->create();
