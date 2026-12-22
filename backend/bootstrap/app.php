<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            \Illuminate\Support\Facades\Route::get('/storage/{path}', function (string $path) {
                $normalized = \App\Support\PublicFileHelper::normalizePath($path);
                if ($normalized === null || ! \App\Support\PublicFileHelper::exists($normalized)) {
                    abort(404);
                }

                return \Illuminate\Support\Facades\Storage::disk('public')->response($normalized, null, [
                    'Cache-Control' => 'public, max-age=3600',
                ]);
            })->where('path', '.*')->name('storage.public');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);
        $middleware->redirectTo(
            guests: '/login',
            users: function ($request) {
                if (\Illuminate\Support\Facades\Auth::guard('karyawan')->check()) {
                    return route('karyawan.dashboard');
                }
                $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
                if ($user && method_exists($user, 'isKaryawan') && $user->isKaryawan()) {
                    return route('karyawan.dashboard');
                }
                return url('/admin');
            }
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();