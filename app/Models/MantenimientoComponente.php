<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MantenimientoComponente extends Model
{
    public const REEMPLAZADO = 'reemplazado';

    public const REPARADO = 'reparado';

    public $timestamps = false;

    /** `nombre`, `marca` y `modelo`: por cuál se reemplazó el procesador, la RAM o el disco (vacíos en el resto y en los viejos). */
    protected $fillable = ['mantenimiento_id', 'componente', 'accion', 'detalle', 'nombre', 'marca', 'modelo', 'anterior', 'orden'];

    /** @return BelongsTo<Mantenimiento, $this> */
    public function mantenimiento(): BelongsTo
    {
        return $this->belongsTo(Mantenimiento::class);
    }
}
