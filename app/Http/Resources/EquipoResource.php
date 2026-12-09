<?php

namespace App\Http\Resources;

use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un equipo tal como lo usan las pantallas: textos vacíos en vez de nulos, el área por su nombre
 * y las fechas como «AAAA-MM-DD».
 *
 * @property Equipo $resource
 */
class EquipoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $e = $this->resource;
        $fecha = fn ($f) => $f?->toDateString() ?? '';

        return [
            'id' => $e->id,
            'tipo' => $e->tipo,
            // En las PC, «pc» o «servidor»; en los equipos de red, su tipo.
            'clasificacion' => $e->clasificacion ?? '',
            'nombre' => $e->nombre,
            'numero_inventario' => $e->numero_inventario,
            'ip' => $e->ip ?? '',
            'marca' => $e->marca ?? '',
            'modelo' => $e->modelo ?? '',
            // Solo en los equipos de red: las bocas (routers y switches) y si tiene Wi-Fi (routers).
            'puertos' => (string) ($e->puertos ?? ''),
            'wifi' => $e->wifi === null ? '' : ($e->wifi ? 'si' : 'no'),
            'sistema_operativo' => $e->sistema_operativo ?? '',
            'interno' => $e->interno ?? '',
            'area' => $e->area->nombre,
            'sector' => $e->sector?->nombre ?? '',
            // Solo en servidores, routers y access points: dónde está instalado.
            'ubicacion_fisica' => $e->ubicacion_fisica ?? '',
            'toner_id' => $e->toner_id,
            'toner' => $e->tipo === Equipo::IMPRESORA && $e->toner
                ? $e->toner->only(['id', 'marca', 'modelo', 'cantidad', 'minimo'])
                : null,
            'componentes' => $e->tipo === Equipo::PC
                ? $e->componentes->map(fn ($c) => $c->only(['id', 'tipo', 'nombre', 'marca', 'modelo']))->values()
                : [],
            'estado' => $e->estado,
            'fecha_baja' => $fecha($e->fecha_baja),
            'motivo_baja' => $e->motivo_baja ?? '',
            'observacion_baja' => $e->observacion_baja ?? '',
            'ubicacion_deposito' => $e->ubicacion_deposito ?? '',
            // Solo en el Depósito y en la ficha.
            'responsable_baja' => $this->when($e->relationLoaded('ultimaBaja'), fn () => EquipoMovimientoResource::quien($e->ultimaBaja)),
            // Solo en la ficha: los últimos movimientos (en los teléfonos, todos) y cuántos hay en total.
            'movimientos' => $this->whenLoaded('movimientos', fn () => EquipoMovimientoResource::collection($e->movimientos)->resolve($request)),
            'movimientos_total' => $this->whenCounted('movimientos'),
            'fecha_reparacion' => $fecha($e->fecha_reparacion),
            'motivo_reparacion' => $e->motivo_reparacion ?? '',
            'created_at' => $fecha($e->created_at),
            'updated_at' => $fecha($e->updated_at),
        ];
    }
}
