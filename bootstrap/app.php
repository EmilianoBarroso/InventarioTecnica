<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\UsuarioActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            UsuarioActivo::class,
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Si superan el límite de intentos de login, mostramos un mensaje amigable en el formulario.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() === 429 && ! $request->expectsJson()) {
                $segundos = $response->headers->get('Retry-After') ?? 60;

                return back()->withErrors([
                    'email' => "Demasiados intentos de acceso. Por favor espera {$segundos} segundos.",
                ]);
            }

            // Un equipo que no existe (o en otra sección) muestra la pantalla «No encontramos esa página».
            if ($response->getStatusCode() === 404 && $request->user() && ! $request->expectsJson()) {
                return Inertia::render('NoEncontrada')->toResponse($request)->setStatusCode(404);
            }

            return $response;
        });
    })->create();
