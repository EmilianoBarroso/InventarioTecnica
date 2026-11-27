<?php

namespace App\Http\Requests\Mantenimientos;

use App\Services\Mantenimientos\MantenimientoBase;
use App\Services\Mantenimientos\RouterMantenimientoService;

/** Alta y edición de un mantenimiento de routers (las reglas están en `RouterMantenimientoService`). */
class GuardarMantenimientoRouterRequest extends GuardarMantenimientoRequest
{
    protected function servicio(): MantenimientoBase
    {
        return app(RouterMantenimientoService::class);
    }
}
