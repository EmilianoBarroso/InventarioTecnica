<?php

namespace App\Http\Controllers;

use App\Http\Resources\EquipoResource;
use App\Http\Resources\TonerResource;
use App\Models\Equipo;
use App\Models\Toner;
use App\Services\Equipos\EstadisticasTonerService;
use Inertia\Inertia;
use Inertia\Response;

/** El tablero: tarjetas, últimos cargados, por área y por mes de cada tipo de equipo. */
class TableroController extends Controller
{
    public function __construct(private EstadisticasTonerService $estadisticas) {}

    public function __invoke(): Response
    {
        return Inertia::render('Tablero', [
            'equipos' => EquipoResource::collection(
                Equipo::with(['area', 'sector', 'toner', 'componentes'])->orderByRaw('DATE(created_at) DESC, id DESC')->get(),
            ),
            'toners' => TonerResource::collection(Toner::with('impresoras')->orderBy('marca')->orderBy('modelo')->get()),
            // Los últimos 6 meses; para otro período está /toner/estadisticas.
            'estadisticasToner' => $this->estadisticas->calcular(),
        ]);
    }
}
