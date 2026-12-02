<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarTonerRequest;
use App\Http\Resources\TonerResource;
use App\Models\Toner;
use App\Services\Equipos\TonerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Stock de tóner: lista, alta, edición, baja y movimientos (entradas y salidas). */
class TonerController extends Controller
{
    public function __construct(private TonerService $toner) {}

    public function index(): Response
    {
        return Inertia::render('Toner', [
            'toners' => TonerResource::collection(Toner::with('impresoras')->orderBy('marca')->orderBy('modelo')->get()),
        ]);
    }

    public function store(GuardarTonerRequest $request): RedirectResponse
    {
        Toner::create($request->datos());

        return back();
    }

    public function update(GuardarTonerRequest $request, Toner $toner): RedirectResponse
    {
        $toner->update($request->datos());

        return back();
    }

    public function destroy(Toner $toner): RedirectResponse
    {
        $this->toner->eliminar($toner);

        return back();
    }

    public function movimiento(Request $request, Toner $toner): RedirectResponse
    {
        $this->toner->registrarMovimiento($toner, $request->input('tipo') === 'salida' ? 'salida' : 'entrada', $request->input('cantidad'));

        return back();
    }
}
