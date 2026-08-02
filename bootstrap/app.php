<?php

use App\Http\Middleware\EnforceCanonicalUrl;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(prepend: [
            EnforceCanonicalUrl::class,
        ]);

        $middleware->authenticateSessions();
        $middleware->redirectGuestsTo(
            fn (): string => route('admin.login')
        );
        $middleware->redirectUsersTo(
            fn (Request $request): string => $request->user()?->role?->role_name === 'admin'
                ? route('dashboard')
                : route('home')
        );

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'midtrans/notification',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() !== 419) {
                return null;
            }

            $message = 'Sesi Anda telah berakhir atau berubah. Halaman telah dimuat ulang; silakan ulangi tindakan terakhir.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'code' => 'session_expired',
                    'reload_url' => url()->previous() ?: route('home'),
                ], 419);
            }

            if ($request->is('admin/*')) {
                return redirect()
                    ->route('admin.login')
                    ->with('session_expired', $message)
                    ->setStatusCode(303);
            }

            return redirect()
                ->back()
                ->withInput($request->except([
                    '_token',
                    '_method',
                    'checkout_token',
                    'password',
                    'password_confirmation',
                    'current_password',
                ]))
                ->with('session_expired', $message)
                ->setStatusCode(303);
        });
    })->create();
