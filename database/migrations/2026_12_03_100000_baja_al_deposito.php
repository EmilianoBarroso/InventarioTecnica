<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Baja al Depósito: `equipos.ubicacion_deposito` dice dónde está guardado ahora y `equipo_movimientos` guarda cada
     * movimiento (`created_at`: cuándo se registró). `usuario` conserva el nombre por si el usuario se elimina después.
     * Cada equipo que ya estaba de baja pasa a tener su movimiento, con su motivo y su observación.
     */
    public function up(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->string('ubicacion_deposito', 120)->nullable()->after('observacion_baja');
        });

        Schema::create('equipo_movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->date('fecha');
            $table->string('ubicacion', 120)->nullable();
            $table->string('area', 120)->nullable();
            $table->string('sector', 120)->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('usuario', 120);
            $table->timestamp('created_at')->nullable();
        });

        $this->pasarBajasAnteriores();
    }

    public function down(): void
    {
        Schema::dropIfExists('equipo_movimientos');
        Schema::table('equipos', fn (Blueprint $table) => $table->dropColumn('ubicacion_deposito'));
    }

    /** De esas bajas no se sabe ni quién las hizo ni dónde quedó el equipo. */
    private function pasarBajasAnteriores(): void
    {
        $ahora = now();

        foreach (DB::table('equipos')->where('estado', 'baja')->orderBy('id')->get() as $equipo) {
            $observaciones = implode(' · ', array_filter([
                $equipo->motivo_baja ? "Motivo: {$equipo->motivo_baja}" : null,
                $equipo->observacion_baja,
            ]));

            DB::table('equipo_movimientos')->insert([
                'equipo_id' => $equipo->id,
                'tipo' => 'baja',
                'fecha' => substr((string) ($equipo->fecha_baja ?? $equipo->updated_at ?? $ahora), 0, 10),
                'observaciones' => $observaciones ?: null,
                'usuario' => 'Sin registrar',
                'created_at' => $ahora,
            ]);
        }
    }
};
