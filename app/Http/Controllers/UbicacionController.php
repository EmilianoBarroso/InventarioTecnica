<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Sector;
use App\Services\Equipos\UbicacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Áreas y sectores, solo del administrador: se crean con «Área nueva» (en «Técnicos») o al guardar un equipo, y se
 * eliminan desde la tarjeta «Ubicación» del alta. Si tienen equipos, llegan `destino_area` y `destino_sector`: a
 * dónde pasan antes de eliminar.
 */
class UbicacionController extends Controller
{
    public function __construct(private UbicacionService $ubicacion) {}

    public function store(Request $request): RedirectResponse
    {
        $this->ubicacion->crear($request->only(['area', 'sector']));

        return back();
    }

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
