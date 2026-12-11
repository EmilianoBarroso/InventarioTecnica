<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Toner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PantallasTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_pantallas_principales_responden(): void
    {
        $this->actingAs(User::factory()->administrador()->create());
        $area = Area::create(['nombre' => 'Guardia']);
        $toner = Toner::create(['marca' => 'HP', 'modelo' => 'CF258A', 'cantidad' => 2, 'minimo' => 1]);

        $equipo = fn (string $tipo, string $numero, array $datos = []) => Equipo::create($datos + [
            'tipo' => $tipo, 'nombre' => $numero, 'numero_inventario' => $numero, 'estado' => Equipo::ALTA, 'area_id' => $area->id,
        ]);
        $pc = $equipo(Equipo::PC, 'INF-0001', ['sistema_operativo' => 'Windows 11']);
        $impresora = $equipo(Equipo::IMPRESORA, 'IMP-0001', ['toner_id' => $toner->id]);
        $telefono = $equipo(Equipo::TELEFONO, 'TEL-0001', ['interno' => '2201']);
        $router = $equipo(Equipo::RED, 'RTR-0001', ['clasificacion' => 'router']);

        foreach ([
            '/', '/pc', "/pc/{$pc->id}", "/pc/{$pc->id}/editar", '/pc/nuevo', '/pc/mantenimientos', '/impresoras', "/impresoras/{$impresora->id}",
            '/telefonos', "/telefonos/{$telefono->id}", '/telefonos/historial', '/equipos-de-red', '/equipos-de-red/historial', "/equipos-de-red/{$router->id}",
            '/toner', "/toner/{$toner->id}", '/toner/historial', '/toner/estadisticas',
        ] as $ruta) {
            $this->get($ruta)->assertOk();
        }
        $this->get('/telefonos/mantenimientos')->assertNotFound();
    }
}
