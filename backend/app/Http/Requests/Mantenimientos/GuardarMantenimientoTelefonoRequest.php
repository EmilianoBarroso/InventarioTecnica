<?php

namespace App\Http\Requests\Mantenimientos;

use App\Services\Mantenimientos\MantenimientoBase;
use App\Services\Mantenimientos\TelefonoMantenimientoService;

/** Alta y edición de un mantenimiento de teléfonos (las reglas están en `TelefonoMantenimientoService`). */
class GuardarMantenimientoTelefonoRequest extends GuardarMantenimientoRequest
{
    protected function servicio(): MantenimientoBase
    {
        return app(TelefonoMantenimientoService::class);
    }
}
