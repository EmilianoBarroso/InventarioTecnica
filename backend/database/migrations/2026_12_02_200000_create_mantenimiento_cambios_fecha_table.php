<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Auditoría de la fecha del mantenimiento: cada vez que un administrador la cambia queda quién, cuándo (`created_at`),
     * la fecha de antes y la de ahora, y la descripción tal como estaba antes de guardar.
     * `usuario` guarda el nombre por si el usuario se elimina después.
     */
    public function up(): void
    {
        Schema::create('mantenimiento_cambios_fecha', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mantenimiento_id')->constrained('mantenimientos')->cascadeOnDelete();
            $table->date('fecha_anterior');
            $table->date('fecha_nueva');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('usuario', 120);
            $table->text('descripcion');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimiento_cambios_fecha');
    }
};
