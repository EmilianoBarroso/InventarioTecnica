<?php

namespace App\Http\Resources;

use App\Models\EquipoMovimiento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un movimiento tal como lo usan las pantallas: textos vacíos en vez de nulos.
 *
 * @property EquipoMovimiento $resource
 */
class EquipoMovimientoResource extends JsonResource
{
    /** Vacío cuando no se sabe quién fue (las bajas anteriores al registro de movimientos). */
    public static function quien(?EquipoMovimiento $m): string
    {
        return ! $m || $m->usuario === EquipoMovimiento::SIN_REGISTRAR ? '' : $m->usuario;
    }

    public function toArray(Request $request): array
    {
        $m = $this->resource;

        return [
            'id' => $m->id,
            'equipo_id' => $m->equipo_id,
            'tipo' => $m->tipo,
            'fecha' => $m->fecha?->toDateString() ?? '',
            'ubicacion' => $m->ubicacion ?? '',
            'area' => $m->area ?? '',
            'sector' => $m->sector ?? '',
            // Solo en el historial de los equipos de red y los teléfonos: la hora y lo que había antes y después.
            'hora' => $m->created_at?->format('H:i') ?? '',
            'area_anterior' => $m->area_anterior ?? '',
            'sector_anterior' => $m->sector_anterior ?? '',
            'ubicacion_fisica' => $m->ubicacion_fisica ?? '',
            'ubicacion_fisica_anterior' => $m->ubicacion_fisica_anterior ?? '',
            'ip' => $m->ip ?? '',
            'ip_anterior' => $m->ip_anterior ?? '',
            // Solo teléfonos: el interno y el detalle de una modificación de datos.
            'interno' => $m->interno ?? '',
            'interno_anterior' => $m->interno_anterior ?? '',
            'cambios' => $m->cambios ?? '',
            // El otro teléfono de un reemplazo; sin id si ya se eliminó.
            'relacionado_id' => $m->relacionado_id,
            'relacionado' => $m->relacionado ?? '',
            'observaciones' => $m->observaciones ?? '',
            'usuario' => self::quien($m),
        ];
    }
}
