<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Cualquier equipo del inventario: PC, impresora, teléfono o router (columna `tipo`).
 */
class Equipo extends Model
{
    public const PC = 'pc';

    public const IMPRESORA = 'impresora';

    public const TELEFONO = 'telefono';

    public const ROUTER = 'router';

    public const TIPOS = [self::PC, self::IMPRESORA, self::TELEFONO, self::ROUTER];

    /** La clasificación de una PC (columna `clasificacion`): un servidor es una PC clasificada como tal. */
    public const CLASE_PC = 'pc';

    public const CLASE_SERVIDOR = 'servidor';

    /** Equivale a `CLASIFICACIONES` de `resources/js/lib/equipo.js`. */
    public const CLASIFICACIONES = [self::CLASE_PC => 'PC', self::CLASE_SERVIDOR => 'Servidor'];

    public const ALTA = 'alta';

    public const REPARACION = 'reparacion';

    public const BAJA = 'baja';

    protected $fillable = [
        'tipo', 'clasificacion', 'nombre', 'numero_inventario', 'ip', 'marca', 'modelo',
        'sistema_operativo', 'tipo_telefono', 'interno', 'area_id', 'sector_id', 'ubicacion_fisica', 'toner_id',
        'estado', 'fecha_baja', 'motivo_baja', 'observacion_baja', 'ubicacion_deposito',
        'fecha_reparacion', 'motivo_reparacion',
    ];

    protected static function booted(): void
    {
        // Toda PC tiene clasificación: sin indicar otra cosa, es una PC (no un servidor).
        static::creating(function (self $equipo) {
            if ($equipo->tipo === self::PC) {
                $equipo->clasificacion ??= self::CLASE_PC;
            }
        });
    }

    protected function casts(): array
    {
        return ['fecha_baja' => 'date', 'fecha_reparacion' => 'date'];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function toner(): BelongsTo
    {
        return $this->belongsTo(Toner::class);
    }

    public function componentes(): HasMany
    {
        return $this->hasMany(Componente::class)->orderBy('orden');
    }

    public function mantenimientos(): HasMany
    {
        return $this->hasMany(Mantenimiento::class);
    }

    /** Sus movimientos en el Depósito, del más reciente al más viejo. */
    public function movimientos(): HasMany
    {
        return $this->hasMany(EquipoMovimiento::class)->orderByDesc('fecha')->orderByDesc('id');
    }

    /** La última vez que se lo dio de baja: dice quién lo mandó al Depósito. */
    public function ultimaBaja(): HasOne
    {
        return $this->hasOne(EquipoMovimiento::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $consulta) => $consulta->where('tipo', EquipoMovimiento::BAJA),
        );
    }

    public function scopeDeTipo(Builder $consulta, string $tipo): Builder
    {
        return $consulta->where('tipo', $tipo);
    }

    /** «De alta» es todo lo que no es baja (incluye las PC en reparación). */
    public function scopeSinBaja(Builder $consulta): Builder
    {
        return $consulta->where('estado', '!=', self::BAJA);
    }

    public function scopeDeBaja(Builder $consulta): Builder
    {
        return $consulta->where('estado', self::BAJA);
    }

    public function esServidor(): bool
    {
        return $this->clasificacion === self::CLASE_SERVIDOR;
    }

    public function estaDeBaja(): bool
    {
        return $this->estado === self::BAJA;
    }

    public function estaEnReparacion(): bool
    {
        return $this->estado === self::REPARACION;
    }
}
