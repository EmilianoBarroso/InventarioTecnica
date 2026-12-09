<?php

namespace App\Http\Resources;

use App\Models\TonerUtilizacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property TonerUtilizacion $resource */
class TonerUtilizacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $u = $this->resource;

        return [
            'id' => $u->id,
            'toner_id' => $u->toner_id,
            'equipo_id' => $u->equipo_id,
            'toner' => $this->whenLoaded('toner', fn () => "{$u->toner->marca} {$u->toner->modelo}"),
            'impresora' => $u->impresora,
            'fecha_instalacion' => $u->fecha_instalacion->toDateString(),
            'contador_inicial' => $u->contador_inicial,
            'fecha_reemplazo' => $u->fecha_reemplazo?->toDateString(),
            'contador_final' => $u->contador_final,
            'paginas' => $u->paginas,
            'en_uso' => $u->fecha_reemplazo === null,
            'usuario' => $u->usuario,
            // Solo si se pidió con `conEsUltima()`; el botón «Anular» además es solo del administrador.
            'anulable' => (bool) ($u->getAttributes()['es_ultima'] ?? false),
        ];
    }
}
