<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mantenimiento extends Model
{
    public const PREVENTIVO = 'preventivo';

    public const CORRECTIVO = 'correctivo';

    public const TIPOS = [self::PREVENTIVO, self::CORRECTIVO];

    /** `tecnico` es el nombre del técnico; `tecnico_id`, su usuario (puede faltar en los mantenimientos viejos). */
    protected $fillable = ['equipo_id', 'fecha', 'tipo', 'descripcion', 'tecnico', 'tecnico_id', 'proveedor', 'fecha_regreso', 'resultado'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_regreso' => 'date'];
    }

    /** @return BelongsTo<Equipo, $this> */
    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    /**
     * El usuario que hizo el mantenimiento (no se llama `tecnico` porque así se llama la columna con su nombre).
     *
     * @return BelongsTo<User, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    /** @return HasMany<MantenimientoComponente, $this> */
    public function componentes(): HasMany
    {
        return $this->hasMany(MantenimientoComponente::class)->orderBy('orden');
    }

    /**
     * Las veces que un administrador le cambió la fecha, de la más vieja a la más nueva.
     *
     * @return HasMany<MantenimientoCambioFecha, $this>
     */
    public function cambiosFecha(): HasMany
    {
        return $this->hasMany(MantenimientoCambioFecha::class)->orderBy('id');
    }
}
