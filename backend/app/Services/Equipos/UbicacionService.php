<?php

namespace App\Services\Equipos;

use App\Models\Area;
use App\Models\Sector;
use App\Support\Texto;

/**
 * Áreas y sectores donde están los equipos. Si el nombre ya existe (sin importar mayúsculas ni tildes) se usa
 * el existente, con su grafía original; si no, se crea. Los sectores se buscan solo dentro de su área.
 */
class UbicacionService
{
    public function area(string $nombre): Area
    {
        $existente = Area::all()->first(fn ($a) => Texto::normalizar($a->nombre) === Texto::normalizar($nombre));

        return $existente ?? Area::create(['nombre' => $nombre]);
    }

    public function sector(Area $area, string $nombre): Sector
    {
        $existente = $area->sectores()->get()->first(fn ($s) => Texto::normalizar($s->nombre) === Texto::normalizar($nombre));

        return $existente ?? $area->sectores()->create(['nombre' => $nombre]);
    }

    /** Las áreas con sus sectores, ordenados por nombre: { "Guardia": ["Admisión", "Box 1", …] }. */
    public function sectoresPorArea(): array
    {
        return Area::with('sectores')->orderBy('nombre')->get()
            ->mapWithKeys(fn ($a) => [$a->nombre => $a->sectores->pluck('nombre')->values()->all()])
            ->all();
    }
}
