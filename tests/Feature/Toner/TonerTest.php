<?php

namespace Tests\Feature\Toner;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Toner;

class TonerTest extends TonerTestCase
{
    public function test_alta_y_validaciones(): void
    {
        $this->post('/toner', ['marca' => 'HP', 'modelo' => 'CF258A', 'cantidad' => '3', 'minimo' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('toner', ['modelo' => 'CF258A', 'cantidad' => 3, 'stock_inicial' => 3]);

        $this->post('/toner', ['marca' => 'hp', 'modelo' => 'cf258a', 'cantidad' => '1', 'minimo' => '1'])
            ->assertSessionHasErrors(['modelo' => 'Ya cargaste ese tóner. Registrá una compra en su stock.']);
        $this->post('/toner', ['marca' => '', 'modelo' => '', 'cantidad' => '-1', 'minimo' => 'x'])->assertSessionHasErrors([
            'marca' => 'Indicá la marca.', 'modelo' => 'Indicá el modelo.',
            'cantidad' => 'La cantidad tiene que ser un número entero, 0 o más.',
            'minimo' => 'El mínimo tiene que ser un número entero, 0 o más.',
        ]);
    }

    public function test_un_toner_que_usa_una_impresora_no_se_elimina(): void
    {
        $toner = Toner::create(['marca' => 'HP', 'modelo' => 'X', 'cantidad' => 2, 'minimo' => 1]);
        Equipo::create([
            'tipo' => Equipo::IMPRESORA, 'nombre' => 'Multifunción', 'numero_inventario' => 'IMP-1', 'marca' => 'HP',
            'modelo' => 'M404', 'estado' => Equipo::ALTA, 'area_id' => Area::create(['nombre' => 'Guardia'])->id,
            'toner_id' => $toner->id,
        ]);

        $this->administrador();

        $this->delete("/toner/{$toner->id}")->assertSessionHasErrors('general');
        $this->assertDatabaseCount('toner', 1);

        Equipo::query()->update(['toner_id' => null]);
        $this->delete("/toner/{$toner->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseCount('toner', 0);
    }

    public function test_el_stock_bajo_el_minimo(): void
    {
        $this->assertTrue((new Toner(['cantidad' => 1, 'minimo' => 2]))->estaBajo());
        $this->assertFalse((new Toner(['cantidad' => 2, 'minimo' => 2]))->estaBajo());
    }

    public function test_cantidad_y_minimo_enormes_se_rechazan_sin_romper(): void
    {
        $this->administrador();

        $this->post('/toner', ['marca' => 'HP', 'modelo' => 'X1', 'cantidad' => '99999999999999999999', 'minimo' => '100000'])
            ->assertSessionHasErrors(['cantidad', 'minimo']);
    }
}
