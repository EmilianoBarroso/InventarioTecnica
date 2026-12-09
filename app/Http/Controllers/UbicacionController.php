<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Sector;
use App\Services\Equipos\UbicacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Eliminar áreas y sectores (desde la tarjeta «Ubicación» del alta). Se crean al guardar un equipo.
 * Si tienen equipos, llegan `destino_area` y `destino_sector`: a dónde pasan antes de eliminar.
 */
class UbicacionController extends Controller
{
    public function __construct(private UbicacionService $ubicacion) {}

    public function destroyArea(Request $request, Area $area): RedirectResponse
    {
        $this->ubicacion->eliminarArea($area, $request->only(['destino_area', 'destino_sector']), $request->user());

        return back();
    }

    public function destroySector(Request $request, Sector $sector): RedirectResponse
    {
        $this->ubicacion->eliminarSector($sector, $request->only(['destino_area', 'destino_sector']), $request->user());

        return back();
    }
}
