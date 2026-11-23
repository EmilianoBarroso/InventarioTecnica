<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MantenimientoComponente extends Model
{
    public const REEMPLAZADO = 'reemplazado';

    public const REPARADO = 'reparado';

    public $timestamps = false;

    protected $fillable = ['mantenimiento_id', 'componente', 'accion', 'detalle', 'anterior', 'orden'];

    public function mantenimiento(): BelongsTo
    {
        return $this->belongsTo(Mantenimiento::class);
    }
}
