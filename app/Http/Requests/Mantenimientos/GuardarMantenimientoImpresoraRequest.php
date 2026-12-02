<?php

namespace App\Http\Requests\Mantenimientos;

use App\Services\Mantenimientos\ImpresoraMantenimientoService;
use App\Services\Mantenimientos\MantenimientoBase;

/** Alta y edición de un mantenimiento de impresoras (las reglas están en `ImpresoraMantenimientoService`). */
class GuardarMantenimientoImpresoraRequest extends GuardarMantenimientoRequest
{
    protected function servicio(): MantenimientoBase
    {
        return app(ImpresoraMantenimientoService::class);
    }
}
