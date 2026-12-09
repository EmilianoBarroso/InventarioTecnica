<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNAS = [
        'area_anterior' => 120, 'sector_anterior' => 120,
        'ubicacion_fisica' => 120, 'ubicacion_fisica_anterior' => 120,
        'ip' => 15, 'ip_anterior' => 15,
    ];

    /**
     * Historial de movimientos de los equipos de red: `equipo_movimientos` guarda además la ubicación y la IP de antes y
     * de después. Cada equipo de red ya cargado recibe su registro inicial, con su fecha de carga y sus datos de hoy
     * (no se sabe quién lo cargó).
     */
    public function up(): void
    {
        Schema::table('equipo_movimientos', function (Blueprint $table) {
            foreach (self::COLUMNAS as $columna => $largo) {
                $table->string($columna, $largo)->nullable();
            }
        });

        $equipos = DB::table('equipos')
            ->join('areas', 'areas.id', '=', 'equipos.area_id')
            ->leftJoin('sectores', 'sectores.id', '=', 'equipos.sector_id')
            ->where('equipos.tipo', 'red')
            ->orderBy('equipos.id')
            ->get(['equipos.id', 'equipos.created_at', 'equipos.ip', 'equipos.ubicacion_fisica', 'areas.nombre as area', 'sectores.nombre as sector']);

        foreach ($equipos as $equipo) {
            $cargado = (string) ($equipo->created_at ?? now());
            DB::table('equipo_movimientos')->insert([
                'equipo_id' => $equipo->id,
                'tipo' => 'ingreso',
                'fecha' => substr($cargado, 0, 10),
                'area' => $equipo->area,
                'sector' => $equipo->sector,
                'ubicacion_fisica' => $equipo->ubicacion_fisica,
                'ip' => $equipo->ip,
                'usuario' => 'Sin registrar',
                'created_at' => $cargado,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('equipo_movimientos')->whereIn('tipo', ['ingreso', 'traslado', 'ip'])->delete();

        Schema::table('equipo_movimientos', fn (Blueprint $table) => $table->dropColumn(array_keys(self::COLUMNAS)));
    }
};
