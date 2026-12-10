<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un movimiento de un equipo (`created_at`: cuándo se registró). No se edita ni se pisa. Todos tienen los del Depósito;
 * los equipos de red, además, su registro inicial y sus cambios de ubicación y de IP; los teléfonos, su registro
 * inicial, sus cambios de asignación, sus intervenciones y las modificaciones de sus datos.
 */
class EquipoMovimiento extends Model
{
    public const BAJA = 'baja';

    public const UBICACION = 'ubicacion';

    public const ALTA = 'alta';

    /** Equipos de red y teléfonos: el registro inicial. */
    public const INGRESO = 'ingreso';

    /** Cambio de área, sector o ubicación física (en los teléfonos, también de interno). */
    public const TRASLADO = 'traslado';

    /** Solo equipos de red: cambio de IP. */
    public const IP = 'ip';

    /** Solo teléfonos: lo que se le hizo. */
    public const INTERVENCION = 'intervencion';

    /** Solo teléfonos: se editaron los datos del aparato. */
    public const MODIFICACION = 'modificacion';

    /** El `usuario` de las bajas anteriores al registro de movimientos. */
    public const SIN_REGISTRAR = 'Sin registrar';

    public const UPDATED_AT = null;

    protected $fillable = [
        'equipo_id', 'tipo', 'fecha', 'ubicacion', 'area', 'sector', 'observaciones', 'user_id', 'usuario',
        'area_anterior', 'sector_anterior', 'ubicacion_fisica', 'ubicacion_fisica_anterior', 'ip', 'ip_anterior',
        'interno', 'interno_anterior', 'cambios',
        'relacionado_id', 'relacionado',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    /** @return BelongsTo<Equipo, $this> */
    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }
}
