<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Al reemplazar el procesador, la RAM o el disco en un mantenimiento se cargan sus campos (como en el alta de la PC):
     * `nombre` es el tipo (DDR4, SSD), `modelo` el modelo o la capacidad y `marca` la marca. Se guardan para volver a
     * mostrarlos al editar. `detalle` se sigue guardando, armado con esos campos, para el historial y el buscador.
     * Los mantenimientos que ya existen quedan con los tres vacíos (solo tienen `detalle`): no se inventa nada.
     */
    public function up(): void
    {
        Schema::table('mantenimiento_componentes', function (Blueprint $table) {
            $table->string('nombre', 80)->default('')->after('detalle');
            $table->string('marca', 80)->default('')->after('nombre');
            $table->string('modelo', 80)->default('')->after('marca');
        });
    }

    public function down(): void
    {
        Schema::table('mantenimiento_componentes', function (Blueprint $table) {
            $table->dropColumn(['nombre', 'marca', 'modelo']);
        });
    }
};
