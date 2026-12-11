<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarTonerRequest;
use App\Http\Resources\ImpresoraTonerResource;
use App\Http\Resources\TonerCompraResource;
use App\Http\Resources\TonerResource;
use App\Http\Resources\TonerUtilizacionResource;
use App\Models\Equipo;
use App\Models\Toner;
use App\Models\TonerCompra;
use App\Models\TonerUtilizacion;
use App\Services\Equipos\EstadisticasTonerService;
use App\Services\Equipos\TonerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tóner: stock con sus compras e instalaciones. Vive junto a las impresoras (pestañas «Impresoras · Tóner»). */
class TonerController extends Controller
{
    public function __construct(private TonerService $toner, private EstadisticasTonerService $estadisticas) {}

    public function index(): Response
    {
        $toners = Toner::conResumen()->with('impresoras')->orderBy('marca')->orderBy('modelo')->get();

        return Inertia::render('Toner', [
            'toners' => TonerResource::collection($toners),
            'impresoras' => ImpresoraTonerResource::deAlta(),
            // La cantidad de la otra pestaña.
            'cantidadImpresoras' => Equipo::deTipo(Equipo::IMPRESORA)->sinBaja()->count(),
        ]);
    }

    /** Todo lo que se instaló, el más reciente primero: en uso y reemplazados. */
    public function historial(): Response
    {
        return Inertia::render('toner/Historial', [
            'utilizaciones' => TonerUtilizacionResource::collection(
                TonerUtilizacion::with('toner')->conEsUltima()->orderByDesc('fecha_instalacion')->orderByDesc('id')->get(),
            ),
            'toners' => TonerResource::collection(Toner::with('impresoras')->orderBy('marca')->orderBy('modelo')->get()),
            'impresoras' => ImpresoraTonerResource::deAlta(),
        ]);
    }

    /** Consumo y rendimiento por semana, mes o seis meses (por defecto, los últimos 6), de todos o de un modelo. */
    public function estadisticas(Request $request): Response
    {
        // Una dirección como `?periodo[]=x` manda una lista: se ignora en vez de romper.
        $texto = fn (string $clave) => is_string($valor = $request->query($clave)) ? $valor : null;

        return Inertia::render('toner/Estadisticas', [
            'estadisticas' => $this->estadisticas->calcular(
                $texto('periodo'), $texto('fecha'), (int) $texto('toner') ?: null,
            ),
            // Para el desplegable de modelo.
            'modelos' => Toner::orderBy('marca')->orderBy('modelo')->get(['id', 'marca', 'modelo']),
        ]);
    }

    public function show(Toner $toner): Response
    {
        $toner = Toner::conResumen()->with('impresoras')->findOrFail($toner->id);

        return Inertia::render('toner/FichaToner', [
            'toner' => new TonerResource($toner),
            'compras' => TonerCompraResource::collection($toner->compras()->get()),
            'utilizaciones' => TonerUtilizacionResource::collection($toner->utilizaciones()->with('toner')->conEsUltima()->get()),
            'impresoras' => ImpresoraTonerResource::deAlta(),
        ]);
    }

    public function store(GuardarTonerRequest $request): RedirectResponse
    {
        $this->toner->crear($request->datos());

        return back();
    }

    public function update(GuardarTonerRequest $request, Toner $toner): RedirectResponse
    {
        $this->toner->actualizar($toner, $request->datos());

        return back();
    }

    public function destroy(Toner $toner): RedirectResponse
    {
        $this->toner->eliminar($toner);

        return back();
    }

    public function compra(Request $request, Toner $toner): RedirectResponse
    {
        $this->toner->registrarCompra($toner, $request->all(), $request->user());

        return back();
    }

    public function eliminarCompra(TonerCompra $compra): RedirectResponse
    {
        $this->toner->eliminarCompra($compra);

        return back();
    }

    public function instalar(Request $request): RedirectResponse
    {
        $this->toner->instalar($request->all(), $request->user());

        return back();
    }

    public function anularInstalacion(TonerUtilizacion $utilizacion): RedirectResponse
    {
        $this->toner->anularInstalacion($utilizacion);

        return back();
    }
}
