<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mantenimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipo_id')->constrained('equipos')->cascadeOnDelete();
            $table->date('fecha')->index();
            $table->string('tipo', 20); // preventivo | correctivo
            $table->text('descripcion');
            $table->string('tecnico', 120);
            $table->timestamps();
        });

        // Componentes arreglados o reemplazados en el mantenimiento (solo PC).
        Schema::create('mantenimiento_componentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mantenimiento_id')->constrained('mantenimientos')->cascadeOnDelete();
            $table->string('componente', 80);
            $table->string('accion', 20);              // reemplazado | reparado
            $table->string('detalle', 200)->default(''); // por cuál se reemplazó
            $table->string('anterior', 200)->default(''); // qué había antes (lo arma la aplicación)
            $table->unsignedSmallInteger('orden')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimiento_componentes');
        Schema::dropIfExists('mantenimientos');
    }
};
