<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tipo de equipo de red (columna `clasificacion`: router, switch o access_point), con sus bocas y si tiene Wi-Fi.
     * Los equipos de red ya cargados eran todos routers.
     */
    public function up(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->unsignedSmallInteger('puertos')->nullable()->after('modelo');
            $table->boolean('wifi')->nullable()->after('puertos');
        });

        DB::table('equipos')->where('tipo', 'red')->update(['clasificacion' => 'router']);
    }

    public function down(): void
    {
        DB::table('equipos')->where('tipo', 'red')->update(['clasificacion' => null]);

        Schema::table('equipos', function (Blueprint $table) {
            $table->dropColumn(['puertos', 'wifi']);
        });
    }
};
