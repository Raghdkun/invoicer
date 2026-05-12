<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Render 403/404/500 (etc.) as Inertia pages so users stay within the
        // SPA shell instead of seeing Laravel's default HTML error templates.
        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request) {
            $status = $response->getStatusCode();
            if (
                ! app()->environment('local')
                && in_array($status, [403, 404, 419, 429, 500, 503], true)
                && $request->header('X-Inertia') === null
                && ! $request->is('portal/*')
            ) {
                return inertia('errors/generic', [
                    'status' => $status,
                ])->toResponse($request)->setStatusCode($status);
            }

            // For Inertia XHR requests we still need the proper status header
            // so the client can react, but a 419 gets a friendly redirect.
            if ($status === 419 && $request->header('X-Inertia')) {
                return back()->with('error', 'The page expired, please try again.');
            }

            return $response;
        });
    })->create();
