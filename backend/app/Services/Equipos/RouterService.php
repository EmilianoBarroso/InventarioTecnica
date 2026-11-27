<?php

namespace App\Services\Equipos;

use App\Models\Equipo;

/** Los routers de la red: solo sus campos (el resto de las reglas son las comunes de `EquipoBase`). */
class RouterService extends EquipoBase
{
    public function tipo(): string
    {
        return Equipo::ROUTER;
    }

    public function campos(): array
    {
        return [
            'nombre' => $this->campoNombre('el router'),
            'numero_inventario' => $this->campoInventario(),
            'marca' => $this->campoMarca(true),
            'modelo' => $this->campoModelo(true),
            'ip' => $this->campoIp(['requerido' => true]),
        ];
    }
}
