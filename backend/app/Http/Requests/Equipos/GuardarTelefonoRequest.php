<?php

namespace App\Http\Requests\Equipos;

use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\TelefonoService;

/** Alta y edición de teléfonos (las reglas están en `TelefonoService`). */
class GuardarTelefonoRequest extends GuardarEquipoRequest
{
    protected function servicio(): EquipoBase
    {
        return app(TelefonoService::class);
    }
}
