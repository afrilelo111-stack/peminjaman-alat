<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'identity.complete' => \App\Http\Middleware\EnsureUserIdentityIsComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        
        // Memastikan request API atau AJAX mengembalikan format JSON
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Penanganan Kustom Tingkat Lanjut untuk Halaman Tidak Ditemukan (404)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Sumber daya atau endpoint yang diminta tidak ditemukan.',
                ], 404);
            }
            // Untuk web, Laravel otomatis merender resources/views/errors/404.blade.php
        });

        // Penanganan Kustom Tingkat Lanjut untuk Akses Ditolak (403)
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak. Anda tidak memiliki izin untuk tindakan ini.',
                ], 403);
            }
            // Untuk web, Laravel otomatis merender resources/views/errors/403.blade.php
        });

    })->create();