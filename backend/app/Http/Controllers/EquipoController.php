<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarEquipoRequest;
use App\Http\Resources\EquipoResource;
use App\Http\Resources\MantenimientoResource;
use App\Http\Resources\TonerResource;
use App\Models\Area;
use App\Models\Equipo;
use App\Models\Toner;
use App\Services\EquipoService;
use App\Services\MantenimientoService;
use App\Support\TiposEquipo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** PC, impresoras, teléfonos y routers: las mismas pantallas y reglas para los cuatro (el tipo viene de la ruta). */
class EquipoController extends Controller
{
    public function __construct(private EquipoService $equipos, private MantenimientoService $mantenimientos) {}

    /** Los equipos de un tipo, los más recientes primero. */
    private function deTipo(string $tipo)
    {
        return EquipoResource::collection(
            Equipo::deTipo($tipo)->with(['area', 'toner', 'componentes'])->orderByRaw('DATE(created_at) DESC, id DESC')->get(),
        );
    }

    /** La ficha o la edición solo existen en la ruta de su propio tipo (/pc/5, no /impresoras/5). */
    private function delTipo(string $tipo, Equipo $equipo): Equipo
    {
        abort_unless($equipo->tipo === $tipo, 404);

        return $equipo->load(['area', 'toner', 'componentes']);
    }

    public function index(string $tipo): Response
    {
        return Inertia::render('equipos/ListadoEquipos', [
            'tipo' => $tipo,
            'equipos' => $this->deTipo($tipo),
            'sugerencias' => $this->mantenimientos->sugerencias(),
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
                $equipo->mantenimientos()->with(['componentes', 'equipo'])->orderByDesc('fecha')->orderByDesc('id')->get(),
            ),
            'sugerencias' => $this->mantenimientos->sugerencias(),
            // Las PC cargadas: la ventana de mantenimiento sugiere componentes a partir de ellas.
            'pcs' => $tipo === Equipo::PC ? $this->deTipo($tipo) : [],
        ]);
    }

    public function store(GuardarEquipoRequest $request): RedirectResponse
    {
        $equipo = $this->equipos->crear($request->tipo(), $request->datos());

        return redirect(TiposEquipo::ruta($equipo->tipo).'/'.$equipo->id);
    }

    public function update(GuardarEquipoRequest $request, Equipo $equipo): RedirectResponse
    {
        $this->equipos->actualizar($equipo, $request->datos());

        return redirect(TiposEquipo::ruta($equipo->tipo).'/'.$equipo->id);
    }

    public function destroy(Equipo $equipo): RedirectResponse
    {
        $this->equipos->eliminar($equipo);

        return redirect(TiposEquipo::ruta($equipo->tipo));
    }

    /** Revisa que el N.º de inventario, la IP (y el interno en teléfonos) no estén repetidos, antes de salir del paso 1. */
    public function verificar(Request $request): RedirectResponse
    {
        $tipo = in_array($request->input('tipo'), Equipo::TIPOS, true) ? $request->input('tipo') : Equipo::PC;
        $this->equipos->lanzar(
            $this->equipos->erroresUnicos($this->equipos->limpiar($tipo, $request->all()), $request->integer('id') ?: null),
        );

        return back();
    }

    public function baja(Request $request, Equipo $equipo): RedirectResponse
    {
        $this->equipos->darDeBaja($equipo, $request->all());

        return back();
    }

    public function alta(Equipo $equipo): RedirectResponse
    {
        $this->equipos->darDeAlta($equipo);

        return back();
    }

    public function reparacion(Request $request, Equipo $equipo): RedirectResponse
    {
        $this->equipos->enviarAReparacion($equipo, $request->all());

        return back();
    }

    public function reparada(Request $request, Equipo $equipo): RedirectResponse
    {
        $this->equipos->marcarReparada($equipo, $request->all());

        return back();
    }

    /** Lo que necesita el asistente de alta y la edición: los del mismo tipo (para avisar parecidos), áreas y tóner. */
    private function datosDelFormulario(string $tipo): array
    {
        return [
            'tipo' => $tipo,
            'equipos' => $this->deTipo($tipo),
            'sugerencias' => $this->mantenimientos->sugerencias(),
            'areas' => Area::orderBy('nombre')->pluck('nombre'),
            'toners' => TonerResource::collection(Toner::with('impresoras')->orderBy('marca')->orderBy('modelo')->get()),
        ];
    }
}
