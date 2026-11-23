<?php

namespace App\Http\Resources;

use App\Models\Mantenimiento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Mantenimiento $resource */
class MantenimientoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $m = $this->resource;

        return [
            'id' => $m->id,
            'equipo_id' => $m->equipo_id,
            'fecha' => $m->fecha->toDateString(),
            'tipo' => $m->tipo,
            'descripcion' => $m->descripcion,
            'tecnico' => $m->tecnico,
            'proveedor' => $m->proveedor,
            'componentes' => $m->componentes->map(fn ($c) => $c->only(['componente', 'accion', 'detalle', 'anterior']))->values(),
            'equipo' => $m->equipo?->only(['id', 'tipo', 'nombre', 'numero_inventario', 'estado']),
        ];
    }
}
