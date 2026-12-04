<?php

namespace App\Http\Controllers;

use App\Http\Resources\EquipoResource;
use App\Models\Equipo;
use App\Services\Equipos\UbicacionService;
use Inertia\Inertia;
use Inertia\Response;

/** El Depósito: los equipos dados de baja de los cuatro tipos, la baja más reciente primero. */
class DepositoController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Deposito', [
            'equipos' => EquipoResource::collection(
                Equipo::deBaja()
                    ->with(['area', 'sector', 'toner', 'componentes', 'ultimaBaja'])
                    ->orderByDesc('fecha_baja')->orderByDesc('id')
                    ->get(),
            ),
            // Para elegir a qué área y sector vuelve un equipo.
            'ubicaciones' => app(UbicacionService::class)->ubicaciones(),
        ]);
    }
}
