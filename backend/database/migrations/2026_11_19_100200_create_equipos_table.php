<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un solo registro para PC, impresoras, teléfonos y routers (columna `tipo`).
     * La IP y el interno son únicos solo entre equipos que no están de baja: eso lo controla la aplicación.
     */
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20)->index(); // pc | impresora | telefono | router
            $table->string('nombre', 120);
            $table->string('numero_inventario', 40)->unique();
            $table->string('ip', 15)->nullable()->index();
            $table->string('marca', 80)->nullable();
            $table->string('modelo', 80)->nullable();
            $table->string('version_windows', 80)->nullable(); // solo PC
            $table->string('tipo_telefono', 20)->nullable();   // solo teléfonos: analogico | ip
            $table->string('interno', 20)->nullable();         // solo teléfonos
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->foreignId('toner_id')->nullable()->constrained('toner')->restrictOnDelete(); // solo impresoras

            $table->string('estado', 20)->default('alta')->index(); // alta | reparacion (solo PC) | baja
            $table->date('fecha_baja')->nullable();
            $table->string('motivo_baja', 120)->nullable();
            $table->text('observacion_baja')->nullable();
            $table->date('fecha_reparacion')->nullable();
            $table->string('motivo_reparacion', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};
