<?php

namespace App\Http\Requests;

use App\Models\Toner;
use App\Services\Equipos\TonerService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Alta y edición de un tóner (las reglas están en `TonerService`). */
class GuardarTonerRequest extends FormRequest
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
            $toner = $this->route('toner');
            $errores = app(TonerService::class)->errores($this->datos(), $toner instanceof Toner ? $toner->id : null);
            foreach ($errores as $campo => $mensaje) {
                $validator->errors()->add($campo, $mensaje);
            }
        }];
    }

    public function datos(): array
    {
        return app(TonerService::class)->limpiar($this->all());
    }
}
