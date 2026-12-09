<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property User $resource */
class TecnicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $u = $this->resource;

        return [
            'id' => $u->id,
            'nombre' => $u->name,
            'email' => $u->email,
            'rol' => $u->rol,
            'rol_etiqueta' => $u->etiquetaRol(),
            'activo' => $u->activo,
            'mantenimientos' => (int) ($u->mantenimientos_count ?? $u->mantenimientos()->count()),
            'es_vos' => $u->id === $request->user()?->id,
        ];
    }
}
