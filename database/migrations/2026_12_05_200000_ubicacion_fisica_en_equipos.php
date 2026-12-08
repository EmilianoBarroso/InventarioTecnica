<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Dónde está instalado un servidor dentro del hospital (texto libre). Los demás equipos la dejan vacía. */
    public function up(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->string('ubicacion_fisica', 120)->nullable()->after('sector_id');
        });
    }

    public function down(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->dropColumn('ubicacion_fisica');
        });
    }
};
