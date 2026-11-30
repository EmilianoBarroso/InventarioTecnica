<?php

use App\Support\SistemasOperativos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // «Versión de Windows» (texto libre) pasa a ser «Sistema operativo» (Windows 7, 10, 11 o Linux).
        Schema::table('equipos', function (Blueprint $table) {
            $table->renameColumn('version_windows', 'sistema_operativo');
        });

        // Las PC ya cargadas: «Windows 11 Pro» → «Windows 11», etc. Lo que no se reconoce queda en «Windows 11».
        foreach (DB::table('equipos')->where('tipo', 'pc')->get(['id', 'sistema_operativo']) as $pc) {
            DB::table('equipos')->where('id', $pc->id)->update(['sistema_operativo' => SistemasOperativos::desde($pc->sistema_operativo)]);
        }
    }

    /** Vuelve el nombre de la columna; los valores quedan simplificados («Windows 11», sin la edición). */
    public function down(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->renameColumn('sistema_operativo', 'version_windows');
        });
    }
};
