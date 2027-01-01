<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
        $middleware->redirectUsersTo('/');
        $middleware->web(append: [\App\Http\Middleware\HeaderKeamanan::class]);
        // IP asli di belakang proxy: hanya dipercaya bila TRUSTED_PROXIES diisi.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Halaman dibuka terlalu lama (sesi/token habis) lalu formulir dikirim: kembali ke formulir yang sama
        // dengan isian yang tadi (kecuali password dan foto) dan pesan yang jelas, bukan halaman "419".
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->ajax() || $request->expectsJson() || ! $request->hasSession()) {
                return null;
            }

            return redirect()->back()
                ->withInput(array_filter(
                    $request->except(['_token', 'file_url']),
                    fn ($k) => ! str_contains($k, 'password') && ! str_contains($k, 'sandi'),
                    ARRAY_FILTER_USE_KEY
                ))
                ->withErrors(['sesi' => 'Halaman terlalu lama dibuka sehingga sesinya habis. Periksa isian Anda, lalu kirim sekali lagi.']);
        });
    })->create();
