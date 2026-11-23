<?php

namespace App\Http\Requests;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Services\MantenimientoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Alta y edición de un mantenimiento (las reglas están en `MantenimientoService`). */
class GuardarMantenimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    /** Si se pasa el tipo de equipo de la pantalla (PC, impresora…), el mantenimiento tiene que ser de uno de ese tipo. */
    private function tipoEquipo(): ?string
    {
        return in_array($this->input('tipo_equipo'), Equipo::TIPOS, true) ? $this->input('tipo_equipo') : null;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $nuevo = ! ($this->route('mantenimiento') instanceof Mantenimiento);
            $errores = app(MantenimientoService::class)->errores($this->datos(), $this->tipoEquipo(), $nuevo);
            foreach ($errores as $campo => $mensaje) {
                $validator->errors()->add($campo, $mensaje);
            }
        }];
    }

    public function datos(): array
    {
        return app(MantenimientoService::class)->limpiar($this->all());
    }
}
