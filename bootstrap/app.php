<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);
        $middleware->append(\App\Http\Middleware\EnsureAccountActive::class);
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserRole::class,
            'kasir.shift' => \App\Http\Middleware\EnsurePreviousShiftClosed::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handleExpiredSession = function (Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman telah berakhir. Silakan muat ulang halaman.',
                ], 419);
            }

            if ($request->is('login') || !auth()->check()) {
                return redirect()->route('login')
                    ->with('warning', 'Sesi halaman telah berakhir. Silakan masuk kembali.');
            }

            return redirect()->back()
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->with('warning', 'Sesi formulir telah berakhir karena terlalu lama tidak aktif. Silakan kirim ulang.');
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($handleExpiredSession) {
            return $handleExpiredSession($request);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($handleExpiredSession) {
            if ($e->getStatusCode() === 419) {
                return $handleExpiredSession($request);
            }
        });
    })->create();
