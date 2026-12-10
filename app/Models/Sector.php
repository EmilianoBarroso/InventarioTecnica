<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un sector dentro de un área (por ejemplo, «Triage» de «Guardia»). El mismo nombre puede estar en dos áreas. */
class Sector extends Model
{
    protected $table = 'sectores';

    protected $fillable = ['area_id', 'nombre'];

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** @return HasMany<Equipo, $this> */
    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class);
    }
}
