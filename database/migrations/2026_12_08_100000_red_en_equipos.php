<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * «Routers» pasa a ser «Equipos de red» (`tipo` = red), que no tienen mantenimiento: se borran los que tenían los
     * routers (sus componentes y cambios de fecha se borran en cascada).
     */
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('mantenimientos')
                ->whereIn('equipo_id', DB::table('equipos')->where('tipo', 'router')->select('id'))
                ->delete();
            DB::table('equipos')->where('tipo', 'router')->update(['tipo' => 'red']);
        });
    }

    /** Devuelve el tipo; los mantenimientos borrados no se recuperan. */
    public function down(): void
    {
        DB::table('equipos')->where('tipo', 'red')->update(['tipo' => 'router']);
    }
};
