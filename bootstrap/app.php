<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\LocalPlayground;

foreach (['framework/views', 'framework/sessions', 'framework/cache/data', 'logs'] as $path) {
    $dir = __DIR__ . '/../storage/' . $path;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__ . '/../routes/web.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(LocalPlayground::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['key', 'qrCode', 'imageBase64', 'imageUrl']);
    })->create();
