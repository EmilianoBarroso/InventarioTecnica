<?php

namespace App\Http\Controllers;

use App\Http\Requests\Mantenimientos\GuardarMantenimientoRequest;
use App\Http\Resources\EquipoResource;
use App\Http\Resources\MantenimientoResource;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Services\Equipos\UbicacionService;
use App\Services\Mantenimientos\MantenimientoBase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Historial de mantenimiento de cada tipo de equipo, y alta, edición y baja de un mantenimiento.
 * Las reglas de cada equipo están en su service (`MantenimientoBase::para($tipo)`).
 */
class MantenimientoController extends Controller
{
    public function index(string $tipo): Response
    {
        return Inertia::render('equipos/Mantenimientos', [
            'tipo' => $tipo,
            'mantenimientos' => MantenimientoResource::collection(
                Mantenimiento::whereHas('equipo', fn ($q) => $q->where('tipo', $tipo))
                    ->with(['componentes', 'cambiosFecha', 'equipo.area', 'equipo.sector'])
                    ->orderByDesc('fecha')->orderByDesc('id')->get(),
            ),
            'equipos' => EquipoResource::collection(
                Equipo::deTipo($tipo)->with(['area', 'sector', 'toner', 'componentes'])->orderByRaw('DATE(created_at) DESC, id DESC')->get(),
            ),
            'sugerencias' => MantenimientoBase::para($tipo)->sugerencias(),
            // Para elegir a qué área y sector vuelve un equipo del Depósito («Dar de alta» desde el historial).
            'ubicaciones' => app(UbicacionService::class)->ubicaciones(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tipo = $this->tipoDe($request) ?? Equipo::find($request->integer('equipo_id'))?->tipo;
        $datos = GuardarMantenimientoRequest::para($tipo)->datos();
        MantenimientoBase::para($tipo)->crear($datos);

        return back();
    }

    public function update(Request $request, Mantenimiento $mantenimiento): RedirectResponse
    {
        $tipo = $this->tipoDe($request) ?? $mantenimiento->equipo?->tipo;
        $datos = GuardarMantenimientoRequest::para($tipo)->datos();
        MantenimientoBase::para($tipo)->actualizar($mantenimiento->load('componentes'), $datos, $request->user());

        return back();
    }

    public function destroy(Mantenimiento $mantenimiento): RedirectResponse
    {
        MantenimientoBase::para($mantenimiento->equipo?->tipo ?? Equipo::PC)->eliminar($mantenimiento);

        return back();
    }

    /** El tipo de equipo de la pantalla desde la que se guarda (PC, impresora…), si viene y es válido. */
    private function tipoDe(Request $request): ?string
    {
        return in_array($request->input('tipo_equipo'), Equipo::TIPOS, true) ? $request->input('tipo_equipo') : null;
    }
}
