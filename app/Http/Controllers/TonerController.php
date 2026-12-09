<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarTonerRequest;
use App\Http\Resources\TonerCompraResource;
use App\Http\Resources\TonerResource;
use App\Http\Resources\TonerUtilizacionResource;
use App\Models\Equipo;
use App\Models\Toner;
use App\Models\TonerCompra;
use App\Services\Equipos\TonerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tóner: stock con sus compras e instalaciones. Vive junto a las impresoras (pestañas «Impresoras · Tóner»). */
class TonerController extends Controller
{
    public function __construct(private TonerService $toner) {}

    /** Las impresoras de alta, con el tóner que tienen instalado: para «Instalar». */
    private function impresoras(): array
    {
        return Equipo::deTipo(Equipo::IMPRESORA)->where('estado', Equipo::ALTA)
            ->with('utilizacionActual.toner')->orderBy('nombre')->get()
            ->map(fn (Equipo $i) => [
                'id' => $i->id,
                'nombre' => $i->nombre,
                'numero_inventario' => $i->numero_inventario,
                'toner_id' => $i->toner_id,
                'instalado' => $i->utilizacionActual ? [
                    'toner' => "{$i->utilizacionActual->toner->marca} {$i->utilizacionActual->toner->modelo}",
                    'fecha' => $i->utilizacionActual->fecha_instalacion->toDateString(),
                    'contador' => $i->utilizacionActual->contador_inicial,
                ] : null,
            ])->all();
    }

    public function index(): Response
    {
        $toners = Toner::conResumen()->with('impresoras')->orderBy('marca')->orderBy('modelo')->get();

        return Inertia::render('Toner', [
            'toners' => TonerResource::collection($toners),
            'impresoras' => $this->impresoras(),
            // La cantidad de la otra pestaña.
            'cantidadImpresoras' => Equipo::deTipo(Equipo::IMPRESORA)->sinBaja()->count(),
        ]);
    }

    public function show(Toner $toner): Response
    {
        $toner = Toner::conResumen()->with('impresoras')->findOrFail($toner->id);

        return Inertia::render('toner/FichaToner', [
            'toner' => new TonerResource($toner),
            'compras' => TonerCompraResource::collection($toner->compras()->get()),
            'utilizaciones' => TonerUtilizacionResource::collection($toner->utilizaciones()->get()),
            'impresoras' => $this->impresoras(),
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

    public function eliminarCompra(Request $request, TonerCompra $compra): RedirectResponse
    {
        $this->toner->eliminarCompra($compra, $request->user());

        return back();
    }

    public function instalar(Request $request): RedirectResponse
    {
        $this->toner->instalar($request->all(), $request->user());

        return back();
    }
}
