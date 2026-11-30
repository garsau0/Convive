<?php

use App\Http\Controllers\ZoneAlert\ZoneAlertController;
use App\Http\Middleware\EnsureStudentToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: static function (): void {
            Route::get('mando/zone-alerts', [ZoneAlertController::class, 'demoZones']);
            Route::post('mando/zone-alerts', [ZoneAlertController::class, 'storeDemo'])
                ->middleware('throttle:demo-zone-alert');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['student' => EnsureStudentToken::class]);
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
