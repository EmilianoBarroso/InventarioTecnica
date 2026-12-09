<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\Usuarios\TecnicoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Alta y edición de un técnico (las reglas están en `TecnicoService`; el permiso, en la ruta: `can:administrar`). */
class GuardarTecnicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $tecnico = $this->route('user');
            $errores = app(TecnicoService::class)->errores($this->datos(), $tecnico instanceof User ? $tecnico : null);
            foreach ($errores as $campo => $mensaje) {
                $validator->errors()->add($campo, $mensaje);
            }
        }];
    }

    public function datos(): array
    {
        return app(TecnicoService::class)->limpiar($this->all());
    }
}
