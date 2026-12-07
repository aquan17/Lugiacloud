<?php

use App\Http\Middleware\CheckAffiliate;
use App\Http\Middleware\CheckVpsStock;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            CheckAffiliate::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'vps.stock' => CheckVpsStock::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            $status = $response->getStatusCode();

            if ($status === 419) {
                return back()->with('error', 'Phiên làm việc đã hết hạn, vui lòng thử lại.');
            }

            // Chặn tuyệt đối lỗi 500/503 thô (SQL/PHP/API) khi chạy production (APP_DEBUG=false)
            if ($status >= 500 && !config('app.debug')) {
                $safeMessage = 'Hệ thống đang gặp sự cố tạm thời. Vui lòng thử lại sau ít phút hoặc liên hệ bộ phận hỗ trợ.';

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $safeMessage,
                    ], $status);
                }

                if ($request->header('X-Inertia')) {
                    return back()->with('error', $safeMessage);
                }
            }

            return $response;
        });
    })->create();
