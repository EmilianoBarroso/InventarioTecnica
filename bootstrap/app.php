<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SoloLectura;
use App\Http\Middleware\UsuarioActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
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
            SoloLectura::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: HandleInertiaRequests::class);
        // Antes de buscar el registro de la dirección: al visor se le responde 403 exista o no.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SoloLectura::class);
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

            // Sin permiso (el visor que escribe, o el usuario común en una pantalla del administrador): se ve dentro
            // de la app. Un cambio enviado desde la pantalla vuelve atrás con el aviso (toast); una página muestra
            // «Sin permiso». Un cambio que no viene de la app (pruebas, `curl`) recibe el 403 tal cual.
            if ($response->getStatusCode() === 403 && $request->user() && ! $request->expectsJson()) {
                $mensaje = $e->getMessage() !== '' && $e->getMessage() !== 'This action is unauthorized.'
                    ? $e->getMessage()
                    : 'No tenés permiso para hacer esto.';

                if ($request->header('X-Inertia') && ! $request->isMethodSafe()) {
                    return back()->withErrors(['general' => $mensaje]);
                }

                if ($request->header('X-Inertia') || $request->isMethodSafe()) {
                    return Inertia::render('SinPermiso', ['mensaje' => $mensaje])->toResponse($request)->setStatusCode(403);
                }
            }

            return $response;
        });
    })->create();
