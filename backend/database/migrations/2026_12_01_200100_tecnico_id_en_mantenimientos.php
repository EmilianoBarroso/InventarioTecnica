<?php

use App\Support\Texto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El técnico pasa a ser un usuario del sistema: `tecnico_id`. La columna `tecnico` (el nombre) se sigue guardando:
     * la usan el historial y el buscador, y conserva el nombre aunque el usuario se elimine.
     * Cada mantenimiento que ya existe se vincula con el usuario del mismo nombre (sin importar mayúsculas ni tildes);
     * los que no coinciden con nadie quedan sin vincular y piden elegir el técnico al editarlos.
     */
    public function up(): void
    {
        Schema::table('mantenimientos', function (Blueprint $table) {
            $table->foreignId('tecnico_id')->nullable()->after('tecnico')->constrained('users')->nullOnDelete();
        });

        $usuarios = DB::table('users')->get(['id', 'name'])->keyBy(fn ($u) => Texto::normalizar($u->name));
        foreach (DB::table('mantenimientos')->distinct()->pluck('tecnico') as $nombre) {
            if ($usuario = $usuarios->get(Texto::normalizar($nombre))) {
                DB::table('mantenimientos')->where('tecnico', $nombre)->update(['tecnico_id' => $usuario->id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('mantenimientos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tecnico_id');
        });
    }
};
