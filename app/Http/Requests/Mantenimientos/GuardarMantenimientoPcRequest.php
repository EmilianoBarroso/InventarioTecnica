<?php

namespace App\Http\Requests\Mantenimientos;

use App\Services\Mantenimientos\MantenimientoBase;
use App\Services\Mantenimientos\PcMantenimientoService;

/** Alta y edición de un mantenimiento de PC (las reglas están en `PcMantenimientoService`). */
class GuardarMantenimientoPcRequest extends GuardarMantenimientoRequest
{
    protected function servicio(): MantenimientoBase
    {
        return app(PcMantenimientoService::class);
    }
}
