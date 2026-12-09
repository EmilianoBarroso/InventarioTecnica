<?php

namespace App\Http\Resources;

use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una impresora de alta con el tóner que tiene instalado: lo que necesita «Instalar / Cambiar tóner».
 *
 * @property Equipo $resource
 */
class ImpresoraTonerResource extends JsonResource
{
    /** Las impresoras de alta (las de reparación o del Depósito no admiten tóner). */
    public static function deAlta(): AnonymousResourceCollection
    {
        return static::collection(
            Equipo::deTipo(Equipo::IMPRESORA)->where('estado', Equipo::ALTA)
                ->with('utilizacionActual.toner')->orderBy('nombre')->get(),
        );
    }

    public function toArray(Request $request): array
    {
        $i = $this->resource;
        $actual = $i->utilizacionActual;

        return [
            'id' => $i->id,
            'nombre' => $i->nombre,
            'numero_inventario' => $i->numero_inventario,
            'toner_id' => $i->toner_id,
            'instalado' => $actual ? [
                'toner' => "{$actual->toner->marca} {$actual->toner->modelo}",
                'fecha' => $actual->fecha_instalacion->toDateString(),
                'contador' => $actual->contador_inicial,
            ] : null,
        ];
    }
}
