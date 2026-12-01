<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * El procesador pasa de tres campos (Marca, Procesador y Modelo) a dos (Marca y «Modelo o descripción»):
     * «Core i5» + «12500» → «Core i5 12500». Solo convierte lo que ya está; no inventa datos.
     */
    public function up(): void
    {
        foreach ($this->procesadores()->get(['id', 'nombre', 'modelo']) as $c) {
            $unido = trim(trim((string) $c->nombre).' '.trim((string) $c->modelo));
            DB::table('componentes')->where('id', $c->id)->update(['nombre' => '', 'modelo' => mb_substr($unido, 0, 80)]);
        }
    }

    /** Vuelve a separar la familia («Core i5») del número («12500»), como lo hacían los datos de ejemplo. */
    public function down(): void
    {
        foreach ($this->procesadores()->get(['id', 'modelo']) as $c) {
            if (preg_match('/^(.*?)[- ]?([A-Z]?\d{4,}[A-Z]*)$/', (string) $c->modelo, $m) && trim($m[1]) !== '') {
                DB::table('componentes')->where('id', $c->id)->update(['nombre' => trim($m[1]), 'modelo' => $m[2]]);
            }
        }
    }

    private function procesadores()
    {
        return DB::table('componentes')->whereRaw('LOWER(tipo) = ?', ['procesador']);
    }
};
