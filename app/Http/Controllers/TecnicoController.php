<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarTecnicoRequest;
use App\Http\Resources\TecnicoResource;
use App\Models\User;
use App\Services\Equipos\UbicacionService;
use App\Services\Usuarios\TecnicoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Técnicos (usuarios del sistema). Todo es del administrador, salvo «Cambiar contraseña» (ver `routes/web.php`). */
class TecnicoController extends Controller
{
    public function __construct(private TecnicoService $tecnicos) {}

    public function index(): Response
    {
        return Inertia::render('Tecnicos', [
            'tecnicos' => TecnicoResource::collection(User::withCount('mantenimientos')->orderBy('name')->get()),
            'roles' => collect(User::ROLES)->map(fn ($etiqueta, $valor) => ['valor' => $valor, 'etiqueta' => $etiqueta])->values(),
            // Para «Área nueva»: las áreas que ya existen, con sus sectores.
            'ubicaciones' => app(UbicacionService::class)->ubicaciones(),
        ]);
    }

    public function store(GuardarTecnicoRequest $request): RedirectResponse
    {
        $this->tecnicos->crear($request->datos());

        return back();
    }

    public function update(GuardarTecnicoRequest $request, User $user): RedirectResponse
    {
        $this->tecnicos->actualizar($user, $request->datos(), $request->user());

        return back();
    }

    public function desactivar(Request $request, User $user): RedirectResponse
    {
        $this->tecnicos->desactivar($user, $request->user());

        return back();
    }

    public function activar(User $user): RedirectResponse
    {
        $this->tecnicos->activar($user);

        return back();
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->tecnicos->eliminar($user);

        return back();
    }

    public function contrasena(Request $request, User $user): RedirectResponse
    {
        $this->tecnicos->restablecerContrasena($user, $this->tecnicos->limpiar($request->all()));

        return back();
    }

    public function miContrasena(Request $request): RedirectResponse
    {
        $this->tecnicos->cambiarMiContrasena($request->user(), $request->all());

        return back();
    }
}
