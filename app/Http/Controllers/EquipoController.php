<?php

namespace App\Http\Controllers;

use App\Http\Requests\Equipos\GuardarEquipoRequest;
use App\Http\Resources\EquipoMovimientoResource;
use App\Http\Resources\EquipoResource;
use App\Http\Resources\ImpresoraTonerResource;
use App\Http\Resources\MantenimientoResource;
use App\Http\Resources\TonerResource;
use App\Http\Resources\TonerUtilizacionResource;
use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\Toner;
use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\UbicacionService;
use App\Services\Mantenimientos\MantenimientoBase;
use App\Support\TiposEquipo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

/**
 * PC, impresoras, teléfonos y equipos de red: las mismas pantallas para los cuatro (el tipo viene de la ruta).
 * Las reglas de cada uno están en su service (`EquipoBase::para($tipo)`).
 */
class EquipoController extends Controller
{
    private const MOVIMIENTOS_EN_FICHA = 5;

    /** Los equipos de un tipo, los más recientes primero. Incluye los de baja, salvo que se pidan solo los activos. */
    private function deTipo(string $tipo, bool $soloActivos = false)
    {
        return EquipoResource::collection(
            Equipo::deTipo($tipo)
                ->when($soloActivos, fn ($consulta) => $consulta->sinBaja())
                ->with(['area', 'sector', 'toner', 'componentes'])
                ->orderByRaw('DATE(created_at) DESC, id DESC')
                ->get(),
        );
    }

    /**
     * Todos los teléfonos, para «Cambiar asignación» y la baja: dicen si un sector se queda sin teléfono y cuáles del
     * Depósito pueden reemplazarlo.
     */
    private function telefonos(string $tipo)
    {
        return $tipo === Equipo::TELEFONO ? $this->deTipo($tipo) : [];
    }

    /** Solo en las impresoras: los modelos de tóner y las impresoras de alta con su tóner instalado. */
    private function datosDeToner(string $tipo): array
    {
        if ($tipo !== Equipo::IMPRESORA) {
            return ['toners' => [], 'impresoras' => []];
        }

        return [
            'toners' => TonerResource::collection(Toner::with('impresoras')->orderBy('marca')->orderBy('modelo')->get()),
            'impresoras' => ImpresoraTonerResource::deAlta(),
        ];
    }

    /** La ficha o la edición solo existen en la ruta de su propio tipo (/pc/5, no /impresoras/5). */
    private function delTipo(string $tipo, Equipo $equipo): Equipo
    {
        abort_unless($equipo->tipo === $tipo, 404);

        return $equipo->load(['area', 'sector', 'toner', 'componentes']);
    }

    /** Lo que sugiere la ventana de mantenimiento, en los tipos que lo tienen. */
    private function sugerencias(string $tipo): array
    {
        return TiposEquipo::conMantenimiento($tipo) ? MantenimientoBase::para($tipo)->sugerencias() : [];
    }

    public function index(string $tipo): Response
    {
        return Inertia::render('equipos/ListadoEquipos', [
            'tipo' => $tipo,
            // La lista muestra solo los activos; los de baja están en el Depósito.
            'equipos' => $this->deTipo($tipo, soloActivos: true),
            'enDeposito' => Equipo::deTipo($tipo)->deBaja()->count(),
            // La cantidad de la pestaña «Tóner», que está junto a las impresoras.
            'cantidadToner' => $tipo === Equipo::IMPRESORA ? Toner::count() : 0,
            // «Cambiar tóner» desde la lista de impresoras.
            ...$this->datosDeToner($tipo),
            // Para «Editar ubicación» (equipos de red) y «Cambiar asignación» (teléfonos), desde la lista.
            'ubicaciones' => in_array($tipo, [Equipo::RED, Equipo::TELEFONO], true) ? app(UbicacionService::class)->ubicaciones() : [],
            'telefonos' => $this->telefonos($tipo),
            'sugerencias' => $this->sugerencias($tipo),
            // La ventana de mantenimiento sugiere componentes de todas las PC cargadas, también las del Depósito.
            'pcs' => $tipo === Equipo::PC ? $this->deTipo($tipo) : [],
        ]);
    }

    /** El historial de todos los teléfonos, el más reciente primero. */
    public function historial(string $tipo): Response
    {
        return Inertia::render('equipos/HistorialTelefonos', [
            'movimientos' => EquipoMovimientoResource::collection(
                EquipoMovimiento::whereRelation('equipo', 'tipo', $tipo)
                    ->orderByDesc('fecha')->orderByDesc('created_at')->orderByDesc('id')->get(),
            ),
            // También los del Depósito: se les pueden registrar intervenciones.
            'telefonos' => $this->deTipo($tipo),
        ]);
    }

    /** El historial de todos los equipos de red (también los del Depósito), el más reciente primero. */
    public function historialRed(): Response
    {
        return Inertia::render('equipos/HistorialRed', [
            'movimientos' => EquipoMovimientoResource::collection(
                EquipoMovimiento::whereRelation('equipo', 'tipo', Equipo::RED)
                    ->orderByDesc('fecha')->orderByDesc('created_at')->orderByDesc('id')->get(),
            ),
            'equipos' => $this->deTipo(Equipo::RED),
        ]);
    }

    public function create(string $tipo): Response
    {
        return Inertia::render('equipos/AltaEquipo', $this->datosDelFormulario($tipo) + ['equipo' => null]);
    }

    public function edit(Equipo $equipo, string $tipo): Response|RedirectResponse
    {
        $equipo = $this->delTipo($tipo, $equipo);
        // Uno del Depósito no se edita: se ve su ficha.
        if ($equipo->estaDeBaja()) {
            return redirect(TiposEquipo::ruta($tipo).'/'.$equipo->id);
        }

        return Inertia::render('equipos/AltaEquipo', $this->datosDelFormulario($tipo) + ['equipo' => new EquipoResource($equipo)]);
    }

    public function show(Equipo $equipo, string $tipo): Response
    {
        $equipo = $this->delTipo($tipo, $equipo);
        // La ficha muestra solo los últimos movimientos, y cuántos hay en total. En los teléfonos, el historial completo.
        $equipo->load(['ultimaBaja', 'movimientos' => function ($consulta) use ($tipo) {
            if ($tipo !== Equipo::TELEFONO) {
                $consulta->limit(self::MOVIMIENTOS_EN_FICHA);
            }
        }])->loadCount('movimientos');

        return Inertia::render('equipos/FichaEquipo', [
            'tipo' => $tipo,
            'equipo' => new EquipoResource($equipo),
            // Para elegir a qué área y sector vuelve un equipo del Depósito.
            'ubicaciones' => app(UbicacionService::class)->ubicaciones(),
            'mantenimientos' => TiposEquipo::conMantenimiento($tipo)
                ? MantenimientoResource::collection(
                    $equipo->mantenimientos()->with(['componentes', 'cambiosFecha', 'equipo.area', 'equipo.sector'])->orderByDesc('fecha')->orderByDesc('id')->get(),
                )
                : [],
            'sugerencias' => $this->sugerencias($tipo),
            'telefonos' => $this->telefonos($tipo),
            // En las impresoras: su historial de tóner y lo que necesita «Cambiar tóner».
            ...$this->datosDeToner($tipo),
            'utilizaciones' => $tipo === Equipo::IMPRESORA
                ? TonerUtilizacionResource::collection($equipo->utilizacionesToner()->with('toner')->conEsUltima()->get())
                : [],
            // Las PC cargadas: la ventana de mantenimiento sugiere componentes a partir de ellas.
            'pcs' => $tipo === Equipo::PC ? $this->deTipo($tipo) : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tipo = in_array($request->input('tipo'), Equipo::TIPOS, true) ? $request->input('tipo') : null;
        $datos = GuardarEquipoRequest::para($tipo)->datos();
        $equipo = EquipoBase::para($tipo)->crear($datos, $request->user());

        return redirect(TiposEquipo::ruta($equipo->tipo).'/'.$equipo->id);
    }

    public function update(Request $request, Equipo $equipo): RedirectResponse
    {
        $datos = GuardarEquipoRequest::para($equipo->tipo)->datos();
        EquipoBase::para($equipo->tipo)->actualizar($equipo, $datos, $request->user());

        return redirect(TiposEquipo::ruta($equipo->tipo).'/'.$equipo->id);
    }

    /** Eliminar definitivamente: solo equipos del Depósito (ver `EquipoBase::eliminar()`). El permiso (administrador) lo pide la ruta. */
    public function destroy(Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->eliminar($equipo);

        // Desde el Depósito se queda en la misma vista, con sus filtros; desde la ficha (que ya no existe) va al Depósito.
        return URL::previousPath() === '/deposito' ? back() : redirect('/deposito');
    }

    /** Revisa que el N.º de inventario, la IP (y el interno en teléfonos) no estén repetidos, antes de salir del paso 1. */
    public function verificar(Request $request): RedirectResponse
    {
        $tipo = in_array($request->input('tipo'), Equipo::TIPOS, true) ? $request->input('tipo') : Equipo::PC;
        $servicio = EquipoBase::para($tipo);
        $id = $request->integer('id') ?: null;
        $errores = $servicio->erroresUnicos($servicio->limpiar($request->all()), $id);
        // Al editar no se revisa lo que no cambia (la IP de un equipo de red).
        $servicio->lanzar($id ? Arr::except($errores, $servicio->camposFijos()) : $errores);

        return back();
    }

    public function baja(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->darDeBaja($equipo, $request->all(), $request->user());

        return back();
    }

    /** «Cambiar asignación» (teléfonos). */
    public function asignacion(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->cambiarAsignacion($equipo, $request->all(), $request->user());

        return back();
    }

    /** «Cambiar teléfono»: sale uno al Depósito y entra otro con el mismo interno. */
    public function reemplazo(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->cambiarTelefono($equipo, $request->all(), $request->user());

        return back();
    }

    /** «Registrar intervención» (teléfonos). */
    public function intervencion(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->registrarIntervencion($equipo, $request->all(), $request->user());

        return back();
    }

    /** «Editar ubicación» (equipos de red). */
    public function ubicacion(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->cambiarUbicacion($equipo, $request->all(), $request->user());

        return back();
    }

    /** «Cambiar IP» (equipos de red). */
    public function ip(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->cambiarIp($equipo, $request->all(), $request->user());

        return back();
    }

    public function ubicacionDeposito(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->cambiarUbicacionDeposito($equipo, $request->all(), $request->user());

        return back();
    }

    public function alta(Request $request, Equipo $equipo): RedirectResponse
    {
        EquipoBase::para($equipo->tipo)->darDeAlta($equipo, $request->all(), $request->user());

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
        return [
            'tipo' => $tipo,
            'equipos' => $this->deTipo($tipo),
            'sugerencias' => $this->sugerencias($tipo),
            // Áreas con sus sectores y cuántos equipos tiene cada uno (para saber si se pueden eliminar).
            'ubicaciones' => app(UbicacionService::class)->ubicaciones(),
            'toners' => TonerResource::collection(Toner::with('impresoras')->orderBy('marca')->orderBy('modelo')->get()),
        ];
    }
}
