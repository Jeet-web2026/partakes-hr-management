<?php

use App\Http\Middleware\EnsurePartakerSessionExists;
use App\Http\Middleware\VerifyFeedbackToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'partaker.session' => EnsurePartakerSessionExists::class,
            'feedback.token' => VerifyFeedbackToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions){
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() === 410) {
                return response()->view('errors.410', [
                    'expiredAt' => $e->getMessage(),
                ], 410);
            }

            return $response;
        });
    })->create();