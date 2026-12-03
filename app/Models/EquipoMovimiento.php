<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un movimiento de un equipo en el Depósito (`created_at`: cuándo se registró). No se edita ni se pisa. */
class EquipoMovimiento extends Model
{
    public const BAJA = 'baja';

    public const UBICACION = 'ubicacion';

    public const ALTA = 'alta';

    /** El `usuario` de las bajas anteriores al registro de movimientos. */
    public const SIN_REGISTRAR = 'Sin registrar';

    public const UPDATED_AT = null;

    protected $fillable = ['equipo_id', 'tipo', 'fecha', 'ubicacion', 'area', 'sector', 'observaciones', 'user_id', 'usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }
}
