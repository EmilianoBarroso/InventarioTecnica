<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un tóner instalado en una impresora. Queda abierto (`fecha_reemplazo` null) mientras se usa; al reemplazarlo se
 * cierra con fecha y contador, y `paginas` guarda el rendimiento. Cada instalación descuenta una unidad del stock.
 */
class TonerUtilizacion extends Model
{
    protected $table = 'toner_utilizaciones';

    protected $fillable = [
        'toner_id', 'equipo_id', 'impresora', 'fecha_instalacion', 'contador_inicial', 'fecha_reemplazo',
        'contador_final', 'paginas', 'toner_anterior_id', 'user_id', 'usuario',
    ];

    protected function casts(): array
    {
        return [
            'fecha_instalacion' => 'date', 'fecha_reemplazo' => 'date', 'contador_inicial' => 'integer',
            'contador_final' => 'integer', 'paginas' => 'integer',
        ];
    }

    public function toner(): BelongsTo
    {
        return $this->belongsTo(Toner::class);
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }
}
