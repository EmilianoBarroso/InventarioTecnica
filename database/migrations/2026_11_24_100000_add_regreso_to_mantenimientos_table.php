<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La vuelta de una impresora enviada al proveedor: cuándo volvió y qué le hicieron.
        Schema::table('mantenimientos', function (Blueprint $table) {
            $table->date('fecha_regreso')->nullable()->after('proveedor');
            $table->string('resultado', 300)->nullable()->after('fecha_regreso');
        });
    }

    public function down(): void
    {
        Schema::table('mantenimientos', function (Blueprint $table) {
            $table->dropColumn(['fecha_regreso', 'resultado']);
        });
    }
};
