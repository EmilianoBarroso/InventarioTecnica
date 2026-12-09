<?php

namespace App\Http\Resources;

use App\Models\Toner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Toner $resource */
class TonerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $t = $this->resource;
        // Lo trae `Toner::conResumen()`: el tablero y el alta no lo necesitan.
        $conResumen = array_key_exists('consumidas', $t->getAttributes());

        return [
            'id' => $t->id,
            'marca' => $t->marca,
            'modelo' => $t->modelo,
            'cantidad' => $t->cantidad,
            'minimo' => $t->minimo,
            'stock_inicial' => $t->stock_inicial,
            $this->mergeWhen($conResumen, fn () => [
                'compradas' => (int) $t->compradas,
                'consumidas' => (int) $t->consumidas,
                'ultimo_precio' => $t->ultimo_precio === null ? null : (float) $t->ultimo_precio,
            ]),
            // Las impresoras que lo usan (un tóner en uso no se puede eliminar).
            'usado_en' => $t->impresoras->map(fn ($i) => $i->only(['id', 'nombre']))->values(),
        ];
    }
}
