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
            // Cuándo se registró (fecha y hora, en hora local): no cambia aunque se edite el mantenimiento.
            'registrado' => $m->created_at?->format('Y-m-d H:i'),
            // Los cambios de fecha que hizo un administrador, del más viejo al más nuevo.
            'cambios_fecha' => $m->cambiosFecha->map(fn ($c) => [
                'fecha_anterior' => $c->fecha_anterior->toDateString(),
                'fecha_nueva' => $c->fecha_nueva->toDateString(),
                'cuando' => $c->created_at?->format('Y-m-d H:i'),
                'usuario' => $c->usuario,
            ])->values(),
            'tipo' => $m->tipo,
            'descripcion' => $m->descripcion,
            'tecnico' => $m->tecnico,
            'tecnico_id' => $m->tecnico_id,
            'proveedor' => $m->proveedor,
            'fecha_regreso' => $m->fecha_regreso?->toDateString(),
            'resultado' => $m->resultado,
            // El envío por el que la impresora sigue en el proveedor (no los anteriores, que ya volvieron).
            'envio_en_curso' => $m->fecha_regreso === null && (bool) $m->equipo?->estaEnReparacion() && $m->equipo->fecha_reparacion?->toDateString() === $m->fecha->toDateString(),
            'componentes' => $m->componentes->map(fn ($c) => $c->only(['componente', 'accion', 'detalle', 'nombre', 'marca', 'modelo', 'anterior']))->values(),
            // Con dónde está (área y sector), que el historial muestra debajo de cada equipo.
            'equipo' => $m->equipo ? $m->equipo->only(['id', 'tipo', 'clasificacion', 'nombre', 'numero_inventario', 'ip', 'estado']) + [
                'area' => $m->equipo->area?->nombre ?? '',
                'sector' => $m->equipo->sector?->nombre ?? '',
            ] : null,
        ];
    }
}
