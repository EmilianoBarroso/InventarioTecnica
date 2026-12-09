<?php

namespace App\Http\Resources;

use App\Models\TonerCompra;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property TonerCompra $resource */
class TonerCompraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $c = $this->resource;

        return [
            'id' => $c->id,
            'fecha' => $c->fecha->toDateString(),
            'cantidad' => $c->cantidad,
            'precio_unitario' => (float) $c->precio_unitario,
            'total' => round($c->cantidad * (float) $c->precio_unitario, 2),
            'usuario' => $c->usuario,
        ];
    }
}
