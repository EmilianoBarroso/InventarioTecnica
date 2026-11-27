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

    protected $fillable = ['equipo_id', 'fecha', 'tipo', 'descripcion', 'tecnico', 'proveedor', 'fecha_regreso', 'resultado'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'fecha_regreso' => 'date'];
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    public function componentes(): HasMany
    {
        return $this->hasMany(MantenimientoComponente::class)->orderBy('orden');
    }
}
