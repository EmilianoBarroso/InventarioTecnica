<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarMantenimientoRequest;
use App\Http\Resources\EquipoResource;
use App\Http\Resources\MantenimientoResource;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Services\MantenimientoService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Historial de mantenimiento de cada tipo de equipo, y alta, edición y baja de un mantenimiento. */
class MantenimientoController extends Controller
{
    public function __construct(private MantenimientoService $mantenimientos) {}

    public function index(string $tipo): Response
    {
        return Inertia::render('equipos/Mantenimientos', [
            'tipo' => $tipo,
            'mantenimientos' => MantenimientoResource::collection(
                Mantenimiento::whereHas('equipo', fn ($q) => $q->where('tipo', $tipo))
                    ->with(['componentes', 'equipo'])
                    ->orderByDesc('fecha')->orderByDesc('id')->get(),
            ),
            'equipos' => EquipoResource::collection(
                Equipo::deTipo($tipo)->with(['area', 'toner', 'componentes'])->orderByRaw('DATE(created_at) DESC, id DESC')->get(),
            ),
            'sugerencias' => $this->mantenimientos->sugerencias(),
        ]);
    }

    public function store(GuardarMantenimientoRequest $request): RedirectResponse
    {
        $this->mantenimientos->crear($request->datos());

        return back();
    }

    public function update(GuardarMantenimientoRequest $request, Mantenimiento $mantenimiento): RedirectResponse
    {
        $this->mantenimientos->actualizar($mantenimiento->load('componentes'), $request->datos());

        return back();
    }

    public function destroy(Mantenimiento $mantenimiento): RedirectResponse
    {
        $this->mantenimientos->eliminar($mantenimiento);

        return back();
    }
}
