<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El rol visor solo mira: se frena todo lo que no sea consultar (y los formularios de alta y edición).
 * Va para todas las rutas, así una ruta nueva queda protegida sin tener que acordarse.
 */
class SoloLectura
{
    /** Lo único que un visor puede enviar: cerrar sesión y cambiar su propia contraseña. */
    private const PERMITIDO = ['salir', 'mi-contrasena'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->esVisor()) {
            $consulta = $request->isMethodSafe() && ! $request->is('*/nuevo', '*/editar');
            abort_unless($consulta || $request->is(...self::PERMITIDO), 403, User::AVISO_VISOR);
        }

        return $next($request);
    }
}
