<?php

namespace App\Http\Controllers;

use App\Http\Requests\Equipos\GuardarEquipoRequest;
use App\Http\Resources\EquipoResource;
use App\Http\Resources\MantenimientoResource;
use App\Http\Resources\TonerResource;
use App\Models\Equipo;
use App\Models\Toner;
use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\UbicacionService;
use App\Services\Mantenimientos\MantenimientoBase;
use App\Support\TiposEquipo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PC, impresoras, teléfonos y routers: las mismas pantallas para los cuatro (el tipo viene de la ruta).
 * Las reglas de cada uno están en su service (`EquipoBase::para($tipo)`).
 */
class EquipoController extends Controller
{
    /** Los equipos de un tipo, los más recientes primero. */
    private function deTipo(string $tipo)
    {
        return EquipoResource::collection(
            Equipo::deTipo($tipo)->with(['area', 'sector', 'toner', 'componentes'])->orderByRaw('DATE(created_at) DESC, id DESC')->get(),
        );
    }

    /** La ficha o la edición solo existen en la ruta de su propio tipo (/pc/5, no /impresoras/5). */
    private function delTipo(string $tipo, Equipo $equipo): Equipo
    {
        abort_unless($equipo->tipo === $tipo, 404);

        return $equipo->load(['area', 'sector', 'toner', 'componentes']);
    }

    public function index(string $tipo): Response
    {
        return Inertia::render('equipos/ListadoEquipos', [
            'tipo' => $tipo,
            'equipos' => $this->deTipo($tipo),
            'sugerencias' => MantenimientoBase::para($tipo)->sugerencias(),
        ]);
    }

    public function create(string $tipo): Response
    {
        return Inertia::render('equipos/AltaEquipo', $this->datosDelFormulario($tipo) + ['equipo' => null]);
    }

    public function edit(Equipo $equipo, string $tipo): Response
    {
        $equipo = $this->delTipo($tipo, $equipo);

        return Inertia::render('equipos/AltaEquipo', $this->datosDelFormulario($tipo) + ['equipo' => new EquipoResource($equipo)]);
    }

    public function show(Equipo $equipo, string $tipo): Response
    {
        $equipo = $this->delTipo($tipo, $equipo);

        return Inertia::render('equipos/FichaEquipo', [
            'tipo' => $tipo,
            'equipo' => new EquipoResource($equipo),
            'mantenimientos' => MantenimientoResource::collection(
                $equipo->mantenimientos()->with(['componentes', 'equipo.area', 'equipo.sector'])->orderByDesc('fecha')->orderByDesc('id')->get(),
            ),
            'sugerencias' => MantenimientoBase::para($tipo)->sugerencias(),
            // Las PC cargadas: la ventana de mantenimiento sugiere componentes a partir de ellas.
            'pcs' => $tipo === Equipo::PC ? $this->deTipo($tipo) : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tipo = in_array($request->input('tipo'), Equipo::TIPOS, true) ? $request->input('tipo') : null;
        $datos = GuardarEquipoRequest::para($tipo)->datos();
        $equipo = EquipoBase::para($tipo)->crear($datos);

        return redirect(TiposEquipo::ruta($equipo->tipo).'/'.$equipo->id);
    }

    public function update(Equipo $equipo): RedirectResponse
    {
        $datos = GuardarEquipoRequest::para($equipo->tipo)->datos();
        EquipoBase::para($equipo->tipo)->actualizar($equipo, $datos);

        return redirect(TiposEquipo::ruta($equipo->tipo).'/'.$equipo->id);
    }

    public function destroy(Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->eliminar($equipo);

        return redirect(TiposEquipo::ruta($equipo->tipo));
    }

    /** Revisa que el N.º de inventario, la IP (y el interno en teléfonos) no estén repetidos, antes de salir del paso 1. */
    public function verificar(Request $request): RedirectResponse
    {
        $tipo = in_array($request->input('tipo'), Equipo::TIPOS, true) ? $request->input('tipo') : Equipo::PC;
        $servicio = EquipoBase::para($tipo);
        $servicio->lanzar($servicio->erroresUnicos($servicio->limpiar($request->all()), $request->integer('id') ?: null));

        return back();
    }

    public function baja(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->darDeBaja($equipo, $request->all());

        return back();
    }

    public function alta(Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->darDeAlta($equipo);

        return back();
    }

    public function reparacion(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->enviarAReparacion($equipo, $request->all());

        return back();
    }

    public function reparada(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->marcarReparada($equipo, $request->all());

        return back();
    }

    /**
     * Lo que necesita el asistente de alta y la edición: los del mismo tipo (para avisar parecidos), las áreas con
     * sus sectores y el tóner.
     */
    private function datosDelFormulario(string $tipo): array
    {
        $sectores = app(UbicacionService::class)->sectoresPorArea();

        return [
            'tipo' => $tipo,
            'equipos' => $this->deTipo($tipo),
            'sugerencias' => MantenimientoBase::para($tipo)->sugerencias(),
            'areas' => array_keys($sectores),
            // { "Guardia": ["Admisión", "Box 1", …] }. Como objeto aunque esté vacío (no como lista).
            'sectores' => (object) $sectores,
            'toners' => TonerResource::collection(Toner::with('impresoras')->orderBy('marca')->orderBy('modelo')->get()),
        ];
    }
}
