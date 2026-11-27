<?php

namespace App\Services\Mantenimientos;

use App\Models\Equipo;

/** Mantenimiento de los teléfonos: por ahora solo las reglas comunes de `MantenimientoBase`. */
class TelefonoMantenimientoService extends MantenimientoBase
{
    public function tipo(): string
    {
        return Equipo::TELEFONO;
    }
}
