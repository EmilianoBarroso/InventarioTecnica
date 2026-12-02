<?php

namespace App\Http\Requests\Equipos;

use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\RouterService;

/** Alta y edición de routers (las reglas están en `RouterService`). */
class GuardarRouterRequest extends GuardarEquipoRequest
{
    protected function servicio(): EquipoBase
    {
        return app(RouterService::class);
    }
}
