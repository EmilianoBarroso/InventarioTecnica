<?php

namespace Tests\Feature\Equipos;

use Illuminate\Support\Facades\DB;

/** La migración que une «Procesador» y «Modelo» en «Modelo o descripción» (HU-09). */
class ProcesadorMigracionTest extends EquipoTestCase
{
    private function migracion()
    {
        return require database_path('migrations/2026_12_01_100000_procesador_modelo_o_descripcion.php');
    }

    public function test_une_la_familia_y_el_numero_y_se_puede_deshacer(): void
    {
        $pc = $this->equipo();
        $proc = $pc->componentes()->create(['tipo' => 'Procesador', 'nombre' => 'Core i5', 'marca' => 'Intel', 'modelo' => '12500']);
        $solo = $pc->componentes()->create(['tipo' => 'procesador', 'nombre' => '', 'marca' => 'AMD', 'modelo' => 'Ryzen 5 5600G']);
        $otro = $pc->componentes()->create(['tipo' => 'Placa de video', 'nombre' => 'GeForce', 'marca' => 'NVIDIA', 'modelo' => 'GT 1030']);

        $this->migracion()->up();

        $this->assertSame(['nombre' => '', 'modelo' => 'Core i5 12500'], (array) DB::table('componentes')->where('id', $proc->id)->first(['nombre', 'modelo']));
        $this->assertSame('Ryzen 5 5600G', DB::table('componentes')->where('id', $solo->id)->value('modelo'));
        $this->assertSame('GeForce', DB::table('componentes')->where('id', $otro->id)->value('nombre'), 'los otros componentes no cambian');

        $this->migracion()->down();

        $this->assertSame(['nombre' => 'Core i5', 'modelo' => '12500'], (array) DB::table('componentes')->where('id', $proc->id)->first(['nombre', 'modelo']));
        $this->assertSame(['nombre' => 'GeForce', 'modelo' => 'GT 1030'], (array) DB::table('componentes')->where('id', $otro->id)->first(['nombre', 'modelo']));
    }
}
