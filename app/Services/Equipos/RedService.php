<?php

namespace App\Services\Equipos;

use App\Models\Equipo;

/** Los equipos de red: solo sus campos (el resto de las reglas son las comunes de `EquipoBase`). */
class RedService extends EquipoBase
{
    public function tipo(): string
    {
        return Equipo::RED;
    }

    public function campos(): array
    {
        return [
            'nombre' => $this->campoNombre('el equipo de red'),
            'numero_inventario' => $this->campoInventario(),
            'marca' => $this->campoMarca(true),
            'modelo' => $this->campoModelo(true),
            'ip' => $this->campoIp(['requerido' => true]),
        ];
    }
}
