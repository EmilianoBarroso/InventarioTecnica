<?php

namespace App\Http\Resources;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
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
        // Vacío cuando no se sabe quién fue (las bajas anteriores al registro de movimientos).
        $quien = fn (?EquipoMovimiento $m) => ! $m || $m->usuario === EquipoMovimiento::SIN_REGISTRAR ? '' : $m->usuario;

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
            'tipo_telefono' => $e->tipo_telefono ?? '',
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
            'responsable_baja' => $this->when($e->relationLoaded('ultimaBaja'), fn () => $quien($e->ultimaBaja)),
            // Solo en la ficha: los últimos movimientos y cuántos hay en total.
            'movimientos' => $this->whenLoaded('movimientos', fn () => $e->movimientos->map(fn ($m) => [
                'id' => $m->id,
                'tipo' => $m->tipo,
                'fecha' => $fecha($m->fecha),
                'ubicacion' => $m->ubicacion ?? '',
                'area' => $m->area ?? '',
                'sector' => $m->sector ?? '',
                // Solo en el historial de los equipos de red: la hora y lo que había antes y después.
                'hora' => $m->created_at?->format('H:i') ?? '',
                'area_anterior' => $m->area_anterior ?? '',
                'sector_anterior' => $m->sector_anterior ?? '',
                'ubicacion_fisica' => $m->ubicacion_fisica ?? '',
                'ubicacion_fisica_anterior' => $m->ubicacion_fisica_anterior ?? '',
                'ip' => $m->ip ?? '',
                'ip_anterior' => $m->ip_anterior ?? '',
                'observaciones' => $m->observaciones ?? '',
                'usuario' => $quien($m),
            ])->values()),
            'movimientos_total' => $this->whenCounted('movimientos'),
            'fecha_reparacion' => $fecha($e->fecha_reparacion),
            'motivo_reparacion' => $e->motivo_reparacion ?? '',
            'created_at' => $fecha($e->created_at),
            'updated_at' => $fecha($e->updated_at),
        ];
    }
}
