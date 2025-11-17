<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Ini adalah middleware yang ditambahkan oleh perintah `install:api`
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        // Di sinilah kita mendaftarkan 'nama panggilan' untuk middleware kita
        $middleware->alias([
            // Ini adalah alias bawaan Laravel, biarkan saja
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            // ... (mungkin ada alias bawaan lainnya di sini)

            // <-- TAMBAHKAN BARIS INI
            'isAdmin' => \App\Http\Middleware\IsAdmin::class,
        ]);

        // ...
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
