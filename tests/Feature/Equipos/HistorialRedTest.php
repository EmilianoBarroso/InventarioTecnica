<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** HU-34: el historial general de los equipos de red (routers, switches y access points juntos). */
class HistorialRedTest extends EquipoTestCase
{
    private function red(array $cambios = []): Equipo
    {
        $this->post('/equipos', $this->conUbicacion($cambios + [
            'tipo' => 'red', 'clasificacion' => 'router', 'nombre' => 'Router de borde', 'numero_inventario' => 'RTR-1',
            'marca' => 'MikroTik', 'modelo' => 'RB4011', 'ip' => '10.10.254.1', 'puertos' => '8', 'wifi' => 'si',
            'area' => 'Guardia', 'sector' => 'Triage', 'ubicacion_fisica' => 'Rack principal',
        ]))->assertSessionHasNoErrors();

        return Equipo::latest('id')->firstOrFail();
    }

    private function telefono(): void
    {
        $this->post('/equipos', $this->conUbicacion([
            'tipo' => 'telefono', 'interno' => '2201', 'numero_inventario' => 'TEL-0001', 'marca' => 'Panasonic',
            'modelo' => 'KX-T7730', 'ip' => '10.20.1.1', 'area' => 'Guardia', 'sector' => 'Box 1',
        ]))->assertSessionHasNoErrors();
    }

    public function test_el_historial_general_trae_solo_los_registros_de_los_equipos_de_red(): void
    {
        $this->red();
        $switch = $this->red(['clasificacion' => 'switch', 'nombre' => 'Switch piso 1', 'numero_inventario' => 'SW-1', 'ip' => '10.10.254.2', 'ubicacion_fisica' => '']);
        $this->telefono();
        $this->post("/equipos/{$switch->id}/ip", ['ip' => '10.10.254.9'])->assertSessionHasNoErrors();

        $this->get('/equipos-de-red/historial')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('equipos/HistorialRed')
            ->has('movimientos', 3)
            ->has('equipos', 2)
            ->where('movimientos.0.tipo', 'ip')
            ->where('movimientos.0.equipo_id', $switch->id));
    }

    public function test_el_historial_general_incluye_los_del_deposito(): void
    {
        $router = $this->red();
        $this->post("/equipos/{$router->id}/baja", ['ubicacion' => 'Estante 3'])->assertSessionHasNoErrors();

        $this->get('/equipos-de-red/historial')->assertInertia(fn (Assert $page) => $page
            ->has('movimientos', 2)
            ->where('movimientos.0.tipo', 'baja')
            ->where('movimientos.0.ubicacion', 'Estante 3')
            ->has('equipos', 1)
            ->where('equipos.0.id', $router->id));
    }

    public function test_el_historial_general_ordena_por_fecha_y_no_por_orden_de_carga(): void
    {
        $router = $this->red();

        // El cambio de IP se carga después, pero con fecha del día anterior.
        $this->travel(-1)->days();
        $this->post("/equipos/{$router->id}/ip", ['ip' => '10.10.254.9'])->assertSessionHasNoErrors();
        $this->travelBack();

        $this->get('/equipos-de-red/historial')->assertInertia(fn (Assert $page) => $page
            ->has('movimientos', 2)
            ->where('movimientos.0.tipo', 'ingreso')
            ->where('movimientos.1.tipo', 'ip'));
    }

    public function test_sin_sesion_va_al_ingreso_y_otros_tipos_no_tienen_historial_general(): void
    {
        auth()->logout();
        $this->get('/equipos-de-red/historial')->assertRedirect('/ingresar');

        $this->actingAs(User::factory()->create());
        $this->get('/pc/historial')->assertNotFound();
    }
}
