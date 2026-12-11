<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un modelo de tóner. Su stock es `stock_inicial` + compras − instalaciones; `cantidad` guarda ese resultado
 * (lo recalcula `TonerService`, no se suma ni se resta).
 * 
 * @property-read int|null $compradas
 * @property-read int|null $consumidas
 * @property-read string|null $ultimo_precio
 * 
 */

class Toner extends Model
{
    protected $table = 'toner';

    protected $fillable = ['marca', 'modelo', 'stock_inicial', 'cantidad', 'minimo'];

    protected static function booted(): void
    {
        // Un tóner nuevo sin stock inicial lo toma de su cantidad.
        static::creating(function (self $toner) {
            if (! array_key_exists('stock_inicial', $toner->getAttributes())) {
                $toner->stock_inicial = $toner->cantidad ?? 0;
            }
        });
    }

    protected function casts(): array
    {
        return ['stock_inicial' => 'integer', 'cantidad' => 'integer', 'minimo' => 'integer'];
    }

    /**
     * Las impresoras que usan este tóner.
     *
     * @return HasMany<Equipo, $this>
     */
    public function impresoras(): HasMany
    {
        return $this->hasMany(Equipo::class)->where('tipo', Equipo::IMPRESORA)->where('estado', '!=', Equipo::BAJA);
    }

    /** @return HasMany<TonerCompra, $this> */
    public function compras(): HasMany
    {
        return $this->hasMany(TonerCompra::class)->orderByDesc('fecha')->orderByDesc('id');
    }

    /** @return HasMany<TonerUtilizacion, $this> */
    public function utilizaciones(): HasMany
    {
        return $this->hasMany(TonerUtilizacion::class)->orderByDesc('fecha_instalacion')->orderByDesc('id');
    }

    /** Suma lo comprado, lo consumido (instalado) y el último precio de compra, para las listas y fichas. */
    public function scopeConResumen(Builder $consulta): Builder
    {
        return $consulta
            ->select('toner.*')
            ->withSum('compras as compradas', 'cantidad')
            ->withCount('utilizaciones as consumidas')
            ->addSelect(['ultimo_precio' => TonerCompra::select('precio_unitario')
                ->whereColumn('toner_id', 'toner.id')->orderByDesc('fecha')->orderByDesc('id')->limit(1)]);
    }

    /** El stock quedó por debajo del mínimo (el tablero avisa). */
    public function estaBajo(): bool
    {
        return $this->cantidad < $this->minimo;
    }
}
