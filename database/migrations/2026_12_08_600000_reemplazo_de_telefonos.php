<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuando un sector se queda sin teléfono entra un reemplazo: cada movimiento de los dos apunta al otro.
     * `relacionado` guarda además el texto del momento («Interno 2201 · TEL-0011»), por si el otro se elimina.
     */
    public function up(): void
    {
        Schema::table('equipo_movimientos', function (Blueprint $table) {
            $table->foreignId('relacionado_id')->nullable()->constrained('equipos')->nullOnDelete();
            $table->string('relacionado', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('equipo_movimientos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('relacionado_id');
            $table->dropColumn('relacionado');
        });
    }
};
