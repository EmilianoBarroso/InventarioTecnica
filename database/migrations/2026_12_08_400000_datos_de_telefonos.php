<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Los teléfonos ya no se distinguen entre analógicos e IP: todos piden su dirección. */
    public function up(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->dropColumn('tipo_telefono');
        });
    }

    public function down(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->string('tipo_telefono', 20)->nullable()->after('sistema_operativo');
        });
    }
};
