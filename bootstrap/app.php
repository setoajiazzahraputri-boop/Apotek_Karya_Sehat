<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureCustomerRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
<<<<<<< HEAD
            'role' => EnsureUserHasRole::class,
=======
            'customer' => EnsureCustomerRole::class,
>>>>>>> cce3266ef383c9069f3fcc7a726e0128670f7410
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
