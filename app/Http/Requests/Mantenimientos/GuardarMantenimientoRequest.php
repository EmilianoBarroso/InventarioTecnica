<?php

namespace App\Http\Requests\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Services\Mantenimientos\MantenimientoBase;
use App\Support\TiposEquipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Alta y edición de un mantenimiento. Hay uno por tipo de equipo (`GuardarMantenimientoPcRequest`…); cada uno indica
 * su service, que tiene las reglas.
 */
abstract class GuardarMantenimientoRequest extends FormRequest
{
    abstract protected function servicio(): MantenimientoBase;

    /**
     * El Request del tipo pedido, ya validado. Las rutas (`/mantenimientos`) no llevan el tipo: el controlador lo saca
     * de la pantalla (`tipo_equipo`) o del equipo elegido.
     */
    public static function para(?string $tipo): self
    {
        if (! $tipo) {
            throw ValidationException::withMessages(['equipo_id' => 'Elegí el equipo.']);
        }

        if (! TiposEquipo::conMantenimiento($tipo)) {
            throw ValidationException::withMessages(['equipo_id' => $tipo === Equipo::TELEFONO
                ? 'Los teléfonos no tienen mantenimiento.'
                : 'Los equipos de red no tienen mantenimiento.']);
        }

        return app(match ($tipo) {
            Equipo::PC => GuardarMantenimientoPcRequest::class,
            Equipo::IMPRESORA => GuardarMantenimientoImpresoraRequest::class,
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
            $nuevo = ! ($this->route('mantenimiento') instanceof Mantenimiento);
            foreach ($this->servicio()->errores($this->datos(), $nuevo) as $campo => $mensaje) {
                $validator->errors()->add($campo, $mensaje);
            }
        }];
    }

    public function datos(): array
    {
        $actual = $this->route('mantenimiento');

        return $this->servicio()->limpiar($this->all(), $actual instanceof Mantenimiento ? $actual : null, $this->user());
    }
}
