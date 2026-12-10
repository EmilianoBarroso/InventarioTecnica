<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una compra de tóner: cuántas unidades llegaron y a qué precio unitario. */
class TonerCompra extends Model
{
    protected $table = 'toner_compras';

    protected $fillable = ['toner_id', 'fecha', 'cantidad', 'precio_unitario', 'user_id', 'usuario'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'cantidad' => 'integer', 'precio_unitario' => 'decimal:2'];
    }

    /** @return BelongsTo<Toner, $this> */
    public function toner(): BelongsTo
    {
        return $this->belongsTo(Toner::class);
    }
}
