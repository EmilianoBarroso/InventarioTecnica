<?php

namespace App\Http\Requests\Equipos;

use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\RedService;

/** Alta y edición de equipos de red (las reglas están en `RedService`). */
class GuardarRedRequest extends GuardarEquipoRequest
{
    protected function servicio(): EquipoBase
    {
        return app(RedService::class);
    }
}
