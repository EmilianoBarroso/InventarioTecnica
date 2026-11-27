<?php

namespace App\Services\Concerns;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Lo que usan todos los services para validar: la fecha de hoy y lanzar los errores. */
trait ValidaDatos
{
    public function hoy(): string
    {
        return Carbon::today()->toDateString();
    }

    /** Lanza el error de validación (422 con { campo: mensaje }) si hay alguno. */
    public function lanzar(array $errores): void
    {
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
    }
}
