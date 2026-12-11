<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TiposEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Como recién instalado: no hay áreas, equipos, tóner ni mantenimientos.
class PantallasSinDatosTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_pantallas_abren_sin_datos_de_inventario(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ADMINISTRADOR]));

        $rutas = [
            '/', '/deposito', '/tecnicos', '/toner', '/toner/historial', '/toner/estadisticas',
            '/telefonos/historial', '/equipos-de-red/historial',
        ];
        foreach (TiposEquipo::RUTAS as $tipo => $ruta) {
            $base = TiposEquipo::ruta($tipo);
            array_push($rutas, $base, "$base/nuevo");
            if (TiposEquipo::conMantenimiento($tipo)) {
                $rutas[] = "$base/mantenimientos";
            }
        }

        foreach ($rutas as $ruta) {
            $this->assertSame(200, $this->get($ruta)->getStatusCode(), "no abre sin datos: $ruta");
        }
    }

    public function test_un_equipo_o_un_toner_que_no_existe_da_404(): void
    {
        $this->actingAs(User::factory()->create(['rol' => User::ADMINISTRADOR]));

        $rutas = ['/toner/999'];
        foreach (TiposEquipo::RUTAS as $tipo => $ruta) {
            $base = TiposEquipo::ruta($tipo);
            array_push($rutas, "$base/999", "$base/999/editar");
        }

        foreach ($rutas as $ruta) {
            $this->assertSame(404, $this->get($ruta)->getStatusCode(), "debería dar 404: $ruta");
        }
    }
}
