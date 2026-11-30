<?php

use App\Support\SectoresDeEjemplo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada área tiene sus sectores («Guardia» → «Triage», «Box 1»…). El mismo nombre puede estar en dos áreas.
        Schema::create('sectores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->string('nombre', 120);
            $table->timestamps();
            $table->unique(['area_id', 'nombre']);
        });

        // Nullable en la base para no tener que reconstruir `equipos`; igual nunca queda vacía:
        // acá se completa en todos los equipos y al guardar el sector es obligatorio (`EquipoBase`).
        Schema::table('equipos', function (Blueprint $table) {
            $table->foreignId('sector_id')->nullable()->after('area_id')->constrained('sectores')->restrictOnDelete();
        });

        // Los equipos que ya estaban cargados: a cada área sus sectores de ejemplo y a cada equipo uno al azar de su área.
        $ahora = now();
        foreach (DB::table('areas')->get(['id', 'nombre']) as $area) {
            $ids = [];
            foreach (SectoresDeEjemplo::de($area->nombre) as $nombre) {
                $ids[] = DB::table('sectores')->insertGetId([
                    'area_id' => $area->id, 'nombre' => $nombre, 'created_at' => $ahora, 'updated_at' => $ahora,
                ]);
            }
            foreach (DB::table('equipos')->where('area_id', $area->id)->pluck('id') as $equipo) {
                DB::table('equipos')->where('id', $equipo)->update(['sector_id' => $ids[array_rand($ids)]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sector_id');
        });
        Schema::dropIfExists('sectores');
    }
};
