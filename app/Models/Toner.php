<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Toner extends Model
{
    protected $table = 'toner';

    protected $fillable = ['marca', 'modelo', 'cantidad', 'minimo'];

    protected function casts(): array
    {
        return ['cantidad' => 'integer', 'minimo' => 'integer'];
    }

    /** Las impresoras que usan este tóner. */
    public function impresoras(): HasMany
    {
        return $this->hasMany(Equipo::class)->where('tipo', Equipo::IMPRESORA);
    }

    /** El stock quedó por debajo del mínimo (el tablero avisa). */
    public function estaBajo(): bool
    {
        return $this->cantidad < $this->minimo;
    }
}
