<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $fillable = ['nombre'];

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class);
    }

    public function sectores(): HasMany
    {
        return $this->hasMany(Sector::class)->orderBy('nombre');
    }
}
