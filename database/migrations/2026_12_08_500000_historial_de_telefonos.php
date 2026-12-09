<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial de los teléfonos: dejan de tener mantenimiento (los cargados se borran, con sus componentes y cambios de
     * fecha en cascada) y `equipo_movimientos` guarda además el interno y el detalle de las modificaciones. Cada teléfono
     * ya cargado recibe su registro inicial, con su fecha de carga y sus datos de hoy (no se sabe quién lo cargó).
     */
    public function up(): void
    {
        DB::table('mantenimientos')
            ->whereIn('equipo_id', DB::table('equipos')->where('tipo', 'telefono')->select('id'))
            ->delete();

        Schema::table('equipo_movimientos', function (Blueprint $table) {
            $table->string('interno', 20)->nullable();
            $table->string('interno_anterior', 20)->nullable();
            $table->text('cambios')->nullable();
        });

        $telefonos = DB::table('equipos')
            ->join('areas', 'areas.id', '=', 'equipos.area_id')
            ->leftJoin('sectores', 'sectores.id', '=', 'equipos.sector_id')
            ->where('equipos.tipo', 'telefono')
            ->orderBy('equipos.id')
            ->get(['equipos.id', 'equipos.created_at', 'equipos.ip', 'equipos.interno', 'areas.nombre as area', 'sectores.nombre as sector']);

        foreach ($telefonos as $telefono) {
            $cargado = (string) ($telefono->created_at ?? now());
            DB::table('equipo_movimientos')->insert([
                'equipo_id' => $telefono->id,
                'tipo' => 'ingreso',
                'fecha' => substr($cargado, 0, 10),
                'area' => $telefono->area,
                'sector' => $telefono->sector,
                'interno' => $telefono->interno,
                'ip' => $telefono->ip,
                'usuario' => 'Sin registrar',
                'created_at' => $cargado,
            ]);
        }
    }

    /** Los mantenimientos borrados no se recuperan. */
    public function down(): void
    {
        $telefonos = DB::table('equipos')->where('tipo', 'telefono')->select('id');
        DB::table('equipo_movimientos')->whereIn('equipo_id', $telefonos)
            ->whereIn('tipo', ['ingreso', 'traslado', 'intervencion', 'modificacion'])->delete();

        Schema::table('equipo_movimientos', fn (Blueprint $table) => $table->dropColumn(['interno', 'interno_anterior', 'cambios']));
    }
};
