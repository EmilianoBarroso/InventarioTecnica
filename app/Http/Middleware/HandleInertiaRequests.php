<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // «Restablecer datos de ejemplo» solo existe en la computadora de desarrollo.
            'datosDeEjemplo' => app()->isLocal(),
            // La sesión, para el menú de usuario (nombre, rol y correo). `rol` es la etiqueta («Administrador») y
            // `administrador` dice si puede lo que solo el administrador puede; `puedeEditar`, si no es visor.
            'auth' => [
                'user' => $request->user()
                    ? [
                        'id' => $request->user()->id,
                        'nombre' => $request->user()->name,
                        'rol' => $request->user()->etiquetaRol(),
                        'administrador' => $request->user()->esAdministrador(),
                        // El visor solo consulta: se le ocultan los botones que cambian algo.
                        'puedeEditar' => ! $request->user()->esVisor(),
                        'email' => $request->user()->email,
                    ]
                    : null,
            ],
        ];
    }
}
