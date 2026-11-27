<?php

namespace App\Http\Requests\Equipos;

use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\PcService;

/** Alta y edición de PC (las reglas están en `PcService`). */
class GuardarPcRequest extends GuardarEquipoRequest
{
    protected function servicio(): EquipoBase
    {
        return app(PcService::class);
    }
}
