<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->trustProxies(at: '*');

        // Register middleware aliases
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->renderable(function (QueryException $e, Request $request) {
            if (strtoupper($request->method()) !== 'DELETE') {
                return null;
            }

            $message = $e->getMessage();
            $code = (string) $e->getCode();
            $isConstraint = str_contains($message, 'FOREIGN KEY constraint failed')
                || str_contains($message, 'Integrity constraint violation')
                || str_contains($message, 'violates foreign key constraint')
                || $code === '23000';

            if (! $isConstraint) {
                return null;
            }

            return redirect()
                ->back()
                ->with('error', 'Cannot delete this record because it is referenced by other records. Remove related items first.');
        });
    })->create();
