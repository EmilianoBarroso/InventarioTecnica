<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El stock del tóner pasa a salir de los movimientos: `stock_inicial` + compras − instalaciones. Lo que había
     * cargado hasta hoy queda como stock inicial. `cantidad` sigue guardando el stock calculado.
     */
    public function up(): void
    {
        Schema::table('toner', function (Blueprint $table) {
            $table->unsignedInteger('stock_inicial')->default(0)->after('modelo');
        });
        DB::table('toner')->update(['stock_inicial' => DB::raw('cantidad')]);

        Schema::create('toner_compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toner_id')->constrained('toner')->restrictOnDelete();
            $table->date('fecha');
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 12, 2);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('usuario', 120);
            $table->timestamps();
        });

        // Una fila por tóner instalado en una impresora; queda abierta (sin `fecha_reemplazo`) mientras se usa.
        Schema::create('toner_utilizaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toner_id')->constrained('toner')->restrictOnDelete();
            // Si se elimina la impresora, el registro queda con su nombre y N.º guardados en `impresora`.
            $table->foreignId('equipo_id')->nullable()->constrained('equipos')->nullOnDelete();
            $table->string('impresora', 200);
            $table->date('fecha_instalacion');
            $table->unsignedInteger('contador_inicial');
            $table->date('fecha_reemplazo')->nullable();
            $table->unsignedInteger('contador_final')->nullable();
            $table->unsignedInteger('paginas')->nullable();
            // El tóner que usaba la impresora antes, para poder anular la instalación.
            $table->foreignId('toner_anterior_id')->nullable()->constrained('toner')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('usuario', 120);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toner_utilizaciones');
        Schema::dropIfExists('toner_compras');
        Schema::table('toner', fn (Blueprint $table) => $table->dropColumn('stock_inicial'));
    }
};
