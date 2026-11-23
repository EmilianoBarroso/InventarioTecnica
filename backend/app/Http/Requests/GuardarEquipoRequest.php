<?php

namespace App\Http\Requests;

use App\Models\Equipo;
use App\Services\EquipoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Alta y edición de un equipo. Las reglas están en `EquipoService` (son las mismas que ya validaba el front),
 * así el asistente, la edición y la verificación de duplicados no repiten código.
 */
class GuardarEquipoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    /** El tipo sale del equipo que se edita o, en un alta, de lo que manda el formulario. */
    public function tipo(): ?string
    {
        $equipo = $this->route('equipo');
        if ($equipo instanceof Equipo) {
            return $equipo->tipo;
        }

        return in_array($this->input('tipo'), Equipo::TIPOS, true) ? $this->input('tipo') : null;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $tipo = $this->tipo();
            if (! $tipo) {
                $validator->errors()->add('general', 'Elegí el tipo de equipo.');

                return;
            }
            $equipo = $this->route('equipo');
            $errores = app(EquipoService::class)->errores($tipo, $this->datos(), $equipo instanceof Equipo ? $equipo->id : null);
            foreach ($errores as $campo => $mensaje) {
                $validator->errors()->add($campo, $mensaje);
            }
        }];
    }

    /** Los datos ya recortados, con la forma que se guarda. */
    public function datos(): array
    {
        return app(EquipoService::class)->limpiar($this->tipo(), $this->all());
    }
}
