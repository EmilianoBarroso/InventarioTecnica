<?php

namespace App\Http\Requests\Equipos;

use App\Models\Equipo;
use App\Services\Equipos\EquipoBase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Alta y edición de un equipo. Hay uno por tipo (`GuardarPcRequest`, `GuardarImpresoraRequest`…); cada uno indica su
 * service, que tiene las reglas (las mismas que valida el asistente en el navegador).
 */
abstract class GuardarEquipoRequest extends FormRequest
{
    abstract protected function servicio(): EquipoBase;

    /**
     * El Request del tipo pedido, ya validado. Las rutas de guardado (`/equipos`) no llevan el tipo:
     * el controlador lo saca del formulario (alta) o del equipo (edición).
     */
    public static function para(?string $tipo): self
    {
        if (! $tipo) {
            throw ValidationException::withMessages(['general' => 'Elegí el tipo de equipo.']);
        }

        return app(match ($tipo) {
            Equipo::PC => GuardarPcRequest::class,
            Equipo::IMPRESORA => GuardarImpresoraRequest::class,
            Equipo::TELEFONO => GuardarTelefonoRequest::class,
            Equipo::RED => GuardarRedRequest::class,
            default => throw new \InvalidArgumentException("Tipo de equipo desconocido: {$tipo}"),
        });
    }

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
            $equipo = $this->route('equipo');
            $errores = $this->servicio()->errores($this->datos(), $equipo instanceof Equipo ? $equipo->id : null);
            foreach ($errores as $campo => $mensaje) {
                $validator->errors()->add($campo, $mensaje);
            }
        }];
    }

    /** Los datos ya recortados, con la forma que se guarda. */
    public function datos(): array
    {
        $equipo = $this->route('equipo');

        return $this->servicio()->limpiar($this->all(), $equipo instanceof Equipo ? $equipo : null);
    }
}
