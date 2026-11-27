<?php

namespace App\Http\Requests\Equipos;

use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\ImpresoraService;

/** Alta y edición de impresoras (las reglas están en `ImpresoraService`). */
class GuardarImpresoraRequest extends GuardarEquipoRequest
{
    protected function servicio(): EquipoBase
    {
        return app(ImpresoraService::class);
    }
}
