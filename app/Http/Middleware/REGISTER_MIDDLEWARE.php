<?php

// File: app/Http/Kernel.php (Laravel 10+) or bootstrap/app.php

/*
|--------------------------------------------------------------------------
| Register Middleware Aliases
|--------------------------------------------------------------------------
|
| Add this to your middleware aliases:
|
| 'admin' => \App\Http\Middleware\AdminMiddleware::class,
|
| For Laravel 11+, add to bootstrap/app.php:
|
| ->withMiddleware(function (Middleware $middleware) {
|     $middleware->alias([
|         'admin' => \App\Http\Middleware\AdminMiddleware::class,
|     ]);
| })
|
*/

return [
    'admin' => \App\Http\Middleware\AdminMiddleware::class,
];
