<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Servidores: un servidor es una PC (`tipo` = pc) con `clasificacion` = servidor. Las PC que ya estaban
     * cargadas quedan como `pc`; en los demás tipos la columna queda vacía.
     */
    public function up(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->string('clasificacion', 20)->nullable()->index()->after('tipo');
        });

        DB::table('equipos')->where('tipo', 'pc')->update(['clasificacion' => 'pc']);
    }

    public function down(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->dropIndex(['clasificacion']);
            $table->dropColumn('clasificacion');
        });
    }
};
