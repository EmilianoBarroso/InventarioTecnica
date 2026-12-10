<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Cualquier equipo del inventario: PC, impresora, teléfono o equipo de red (columna `tipo`).
 */
class Equipo extends Model
{
    public const PC = 'pc';

    public const IMPRESORA = 'impresora';

    public const TELEFONO = 'telefono';

    public const RED = 'red';

    public const TIPOS = [self::PC, self::IMPRESORA, self::TELEFONO, self::RED];

    /** La clasificación de una PC (columna `clasificacion`): un servidor es una PC clasificada como tal. */
    public const CLASE_PC = 'pc';

    public const CLASE_SERVIDOR = 'servidor';

    /** Equivale a `CLASIFICACIONES` de `resources/js/lib/equipo.js`. */
    public const CLASIFICACIONES = [self::CLASE_PC => 'PC', self::CLASE_SERVIDOR => 'Servidor'];

    /** El tipo de equipo de red (misma columna `clasificacion`). */
    public const CLASE_ROUTER = 'router';

    public const CLASE_SWITCH = 'switch';

    public const CLASE_ACCESS_POINT = 'access_point';

    /** Equivale a `CLASIFICACIONES_RED` de `resources/js/lib/equipo.js`. */
    public const CLASIFICACIONES_RED = [
        self::CLASE_ROUTER => 'Router', self::CLASE_SWITCH => 'Switch', self::CLASE_ACCESS_POINT => 'Access Point',
    ];

    public const ALTA = 'alta';

    public const REPARACION = 'reparacion';

    public const BAJA = 'baja';

    protected $fillable = [
        'tipo', 'clasificacion', 'nombre', 'numero_inventario', 'ip', 'marca', 'modelo', 'puertos', 'wifi',
        'sistema_operativo', 'interno', 'area_id', 'sector_id', 'ubicacion_fisica', 'toner_id',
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
        return ['fecha_baja' => 'date', 'fecha_reparacion' => 'date', 'puertos' => 'integer', 'wifi' => 'boolean'];
    }

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** @return BelongsTo<Sector, $this> */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    /** @return BelongsTo<Toner, $this> */
    public function toner(): BelongsTo
    {
        return $this->belongsTo(Toner::class);
    }

    /**
     * Los tóner que se instalaron en esta impresora, el más reciente primero.
     *
     * @return HasMany<TonerUtilizacion, $this>
     */
    public function utilizacionesToner(): HasMany
    {
        return $this->hasMany(TonerUtilizacion::class)->orderByDesc('fecha_instalacion')->orderByDesc('id');
    }

    /**
     * El tóner instalado hoy (el registro sin fecha de reemplazo).
     *
     * @return HasOne<TonerUtilizacion, $this>
     */
    public function utilizacionActual(): HasOne
    {
        return $this->hasOne(TonerUtilizacion::class)->ofMany(['id' => 'max'], fn (Builder $consulta) => $consulta->whereNull('fecha_reemplazo'));
    }

    /** @return HasMany<Componente, $this> */
    public function componentes(): HasMany
    {
        return $this->hasMany(Componente::class)->orderBy('orden');
    }

    /** @return HasMany<Mantenimiento, $this> */
    public function mantenimientos(): HasMany
    {
        return $this->hasMany(Mantenimiento::class);
    }

    /**
     * Sus movimientos (ver `EquipoMovimiento`), del más reciente al más viejo.
     *
     * @return HasMany<EquipoMovimiento, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(EquipoMovimiento::class)->orderByDesc('fecha')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * La última vez que se lo dio de baja: dice quién lo mandó al Depósito.
     *
     * @return HasOne<EquipoMovimiento, $this>
     */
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

    /** «el servidor», «el access point»: para los mensajes que dependen de la clasificación. */
    public static function queEs(?string $clasificacion): ?string
    {
        return match ($clasificacion) {
            self::CLASE_SERVIDOR => 'el servidor',
            self::CLASE_ROUTER => 'el router',
            self::CLASE_SWITCH => 'el switch',
            self::CLASE_ACCESS_POINT => 'el access point',
            default => null,
        };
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
