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

        return [
            'id' => $t->id,
            'marca' => $t->marca,
            'modelo' => $t->modelo,
            'cantidad' => $t->cantidad,
            'minimo' => $t->minimo,
            // Las impresoras que lo usan (un tóner en uso no se puede eliminar).
            'usado_en' => $t->impresoras->map(fn ($i) => $i->only(['id', 'nombre']))->values(),
        ];
    }
}
