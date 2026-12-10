<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un cambio de la fecha de un mantenimiento hecho por un administrador (`created_at`: cuándo se hizo). */
class MantenimientoCambioFecha extends Model
{
    protected $table = 'mantenimiento_cambios_fecha';

    public const UPDATED_AT = null;

    protected $fillable = ['mantenimiento_id', 'fecha_anterior', 'fecha_nueva', 'user_id', 'usuario', 'descripcion'];

    protected function casts(): array
    {
        return ['fecha_anterior' => 'date', 'fecha_nueva' => 'date'];
    }

    /** @return BelongsTo<Mantenimiento, $this> */
    public function mantenimiento(): BelongsTo
    {
        return $this->belongsTo(Mantenimiento::class);
    }
}
