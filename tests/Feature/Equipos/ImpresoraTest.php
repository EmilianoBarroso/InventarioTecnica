<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use App\Models\Toner;

/** Impresoras: alta con tóner y campos obligatorios (`ImpresoraService`). Los envíos al proveedor están en Mantenimientos/ImpresoraTest. */
class ImpresoraTest extends EquipoTestCase
{
    public function test_da_de_alta_una_impresora_con_su_toner(): void
    {
        $toner = Toner::create(['marca' => 'HP', 'modelo' => 'CF258A', 'cantidad' => 2, 'minimo' => 1]);
        $datos = $this->conUbicacion([
            'tipo' => 'impresora', 'nombre' => 'Impresora de guardia', 'numero_inventario' => 'imp-1', 'marca' => 'HP',
            'modelo' => 'M404', 'area' => 'Guardia', 'sector' => 'Triage',
        ]);

        $this->post('/equipos', $datos + ['toner_id' => 9999])->assertSessionHasErrors(['toner_id' => 'Elegí un tóner de la lista.']);
        $this->post('/equipos', $datos + ['toner_id' => $toner->id.'abc'])->assertSessionHasErrors(['toner_id' => 'Elegí un tóner de la lista.']);
        $this->post('/equipos', $datos + ['toner_id' => $toner->id])->assertSessionHasNoErrors();

        $impresora = Equipo::where('numero_inventario', 'IMP-1')->firstOrFail();
        $this->assertSame($toner->id, $impresora->toner_id);
        $this->assertNull($impresora->ip, 'la IP es opcional (puede ir por USB)');
    }

    public function test_pide_nombre_marca_y_modelo(): void
    {
        $this->post('/equipos', ['tipo' => 'impresora'])->assertSessionHasErrors([
            'nombre' => 'Indicá un nombre para reconocer la impresora.', 'marca' => 'Indicá la marca.', 'modelo' => 'Indicá el modelo.',
        ]);
    }

    public function test_no_acepta_datos_en_blanco_ni_demasiado_largos(): void
    {
        $this->post('/equipos', ['tipo' => 'impresora', 'nombre' => '   ', 'marca' => '   ', 'modelo' => '   '])
            ->assertSessionHasErrors(['nombre', 'marca', 'modelo']);

        $largo = str_repeat('a', 300);
        $this->post('/equipos', ['tipo' => 'impresora', 'nombre' => $largo, 'marca' => $largo, 'modelo' => $largo])
            ->assertSessionHasErrors(['nombre', 'marca', 'modelo']);

        $this->assertSame(0, Equipo::count());
    }
}
