<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Toner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TonerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_alta_y_validaciones(): void
    {
        $this->post('/toner', ['marca' => 'HP', 'modelo' => 'CF258A', 'cantidad' => '3', 'minimo' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('toner', ['modelo' => 'CF258A', 'cantidad' => 3]);

        $this->post('/toner', ['marca' => 'hp', 'modelo' => 'cf258a', 'cantidad' => '1', 'minimo' => '1'])
            ->assertSessionHasErrors(['modelo' => 'Ya cargaste ese tóner. Registrá una entrada en su stock.']);
        $this->post('/toner', ['marca' => '', 'modelo' => '', 'cantidad' => '-1', 'minimo' => 'x'])->assertSessionHasErrors([
            'marca' => 'Indicá la marca.', 'modelo' => 'Indicá el modelo.',
            'cantidad' => 'La cantidad tiene que ser un número entero, 0 o más.',
            'minimo' => 'El mínimo tiene que ser un número entero, 0 o más.',
        ]);
    }

    public function test_entradas_y_salidas_de_stock(): void
    {
        $toner = Toner::create(['marca' => 'HP', 'modelo' => 'X', 'cantidad' => 2, 'minimo' => 1]);

        $this->post("/toner/{$toner->id}/movimientos", ['tipo' => 'entrada', 'cantidad' => '3']);
        $this->assertSame(5, $toner->fresh()->cantidad);

        $this->post("/toner/{$toner->id}/movimientos", ['tipo' => 'salida', 'cantidad' => '4']);
        $this->assertSame(1, $toner->fresh()->cantidad);

        $this->post("/toner/{$toner->id}/movimientos", ['tipo' => 'salida', 'cantidad' => '2'])
            ->assertSessionHasErrors(['cantidad' => 'Solo quedan 1 en stock.']);
        $this->post("/toner/{$toner->id}/movimientos", ['tipo' => 'entrada', 'cantidad' => '0'])
            ->assertSessionHasErrors(['cantidad' => 'Indicá cuántas unidades, un número entero de 1 o más.']);
        $this->assertSame(1, $toner->fresh()->cantidad);
    }

    public function test_un_toner_que_usa_una_impresora_no_se_elimina(): void
    {
        $toner = Toner::create(['marca' => 'HP', 'modelo' => 'X', 'cantidad' => 2, 'minimo' => 1]);
        Equipo::create([
            'tipo' => Equipo::IMPRESORA, 'nombre' => 'Multifunción', 'numero_inventario' => 'IMP-1', 'marca' => 'HP',
            'modelo' => 'M404', 'estado' => Equipo::ALTA, 'area_id' => Area::create(['nombre' => 'Guardia'])->id,
            'toner_id' => $toner->id,
        ]);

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
}
