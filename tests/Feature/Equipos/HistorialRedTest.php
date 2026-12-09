<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Pagina;

/** El historial de movimientos de los equipos de red: registro inicial, ubicación, IP y Depósito. */
class HistorialRedTest extends EquipoTestCase
{
    private function datosRouter(array $cambios = []): array
    {
        return $cambios + [
            'tipo' => 'red', 'clasificacion' => 'router', 'nombre' => 'Router de borde', 'numero_inventario' => 'RTR-1',
            'marca' => 'MikroTik', 'modelo' => 'RB4011', 'ip' => '10.10.254.1', 'puertos' => '8', 'wifi' => 'si',
            'area' => 'Guardia', 'sector' => 'Triage', 'ubicacion_fisica' => 'Rack principal',
        ];
    }

    private function router(array $cambios = []): Equipo
    {
        $this->post('/equipos', $this->datosRouter($cambios))->assertSessionHasNoErrors();

        return Equipo::latest('id')->firstOrFail();
    }

    public function test_el_alta_deja_el_registro_inicial_con_usuario_fecha_y_hora(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 14:32'));
        $usuario = User::factory()->create(['name' => 'Mariana Torres']);
        $this->actingAs($usuario);

        $equipo = $this->router();

        $inicial = $equipo->movimientos()->sole();
        $this->assertSame(
            [EquipoMovimiento::INGRESO, 'Guardia', 'Triage', 'Rack principal', '10.10.254.1', $usuario->id, 'Mariana Torres'],
            [$inicial->tipo, $inicial->area, $inicial->sector, $inicial->ubicacion_fisica, $inicial->ip, $inicial->user_id, $inicial->usuario],
        );
        $this->get("/equipos-de-red/{$equipo->id}")->assertInertia(fn (Pagina $pagina) => $pagina
            ->where('equipo.movimientos.0.fecha', '2026-12-03')
            ->where('equipo.movimientos.0.hora', '14:32')
            ->where('equipo.movimientos_total', 1)
        );
    }

    public function test_los_otros_equipos_no_tienen_registro_inicial(): void
    {
        $this->post('/equipos', $this->datosPc())->assertSessionHasNoErrors();

        $this->assertDatabaseCount('equipo_movimientos', 0);
    }

    public function test_cada_cambio_de_ubicacion_y_de_ip_queda_sin_pisar_los_anteriores(): void
    {
        $equipo = $this->router();

        $this->post("/equipos/{$equipo->id}/ubicacion", ['area' => 'Farmacia', 'sector' => 'Dispensa', 'ubicacion_fisica' => 'Rack 2'])
            ->assertSessionHasNoErrors();
        $this->post("/equipos/{$equipo->id}/ip", ['ip' => '10.10.254.9'])->assertSessionHasNoErrors();

        $equipo->refresh();
        $this->assertSame(['Farmacia', 'Dispensa', 'Rack 2', '10.10.254.9'], [
            $equipo->area->nombre, $equipo->sector->nombre, $equipo->ubicacion_fisica, $equipo->ip,
        ]);
        [$ip, $traslado, $inicial] = $equipo->movimientos()->get()->all();
        $this->assertSame(['10.10.254.1', '10.10.254.9'], [$ip->ip_anterior, $ip->ip]);
        $this->assertSame(
            ['Guardia', 'Triage', 'Rack principal', 'Farmacia', 'Dispensa', 'Rack 2'],
            [$traslado->area_anterior, $traslado->sector_anterior, $traslado->ubicacion_fisica_anterior, $traslado->area, $traslado->sector, $traslado->ubicacion_fisica],
        );
        $this->assertSame([EquipoMovimiento::INGRESO, 'Rack principal'], [$inicial->tipo, $inicial->ubicacion_fisica]);
        $this->assertNotNull($traslado->user_id);
        $this->assertNotNull($ip->created_at);
    }

    public function test_el_switch_cambia_de_ubicacion_sin_ubicacion_fisica(): void
    {
        $switch = $this->router(['clasificacion' => 'switch']);

        $this->post("/equipos/{$switch->id}/ubicacion", ['area' => 'Guardia', 'sector' => 'Box 1', 'ubicacion_fisica' => 'No va'])
            ->assertSessionHasNoErrors();

        $this->assertNull($switch->refresh()->ubicacion_fisica);
        $this->assertSame('Box 1', $switch->sector->nombre);
    }

    public function test_errores_al_editar_la_ubicacion(): void
    {
        $equipo = $this->router();
        $ruta = "/equipos/{$equipo->id}/ubicacion";

        $this->post($ruta, [])->assertSessionHasErrors([
            'area' => 'Elegí el área donde está el equipo.',
            'sector' => 'Elegí el sector donde está el equipo.',
            'ubicacion_fisica' => 'Indicá dónde está instalado el router.',
        ]);
        $this->post($ruta, ['area' => 'guardia', 'sector' => 'TRIAGE', 'ubicacion_fisica' => 'Rack principal'])
            ->assertSessionHasErrors(['general' => 'Es la misma ubicación que tiene ahora.']);

        $equipo->update(['estado' => Equipo::BAJA]);
        $this->post($ruta, ['area' => 'Farmacia', 'sector' => 'Dispensa', 'ubicacion_fisica' => 'Rack 2'])
            ->assertSessionHasErrors('general');

        $this->assertSame(1, $equipo->movimientos()->count());
    }

    public function test_errores_al_cambiar_la_ip(): void
    {
        $this->equipo(['nombre' => 'PC de guardia', 'numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1']);
        $equipo = $this->router();

        foreach ([
            '' => 'Indicá la IP del equipo.',
            '10.10.300.1' => 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.',
            '10.10.254.1' => 'Es la misma IP que tiene ahora.',
            '10.0.0.1' => 'Esa IP ya la usa «PC de guardia» (INF-0001).',
        ] as $ip => $mensaje) {
            $this->post("/equipos/{$equipo->id}/ip", ['ip' => $ip])->assertSessionHasErrors(['ip' => $mensaje]);
        }

        $this->assertSame(1, $equipo->movimientos()->count());
    }

    public function test_los_otros_equipos_no_usan_estas_ventanas(): void
    {
        $pc = $this->equipo();

        $this->post("/equipos/{$pc->id}/ip", ['ip' => '10.0.0.9'])->assertSessionHasErrors('general');
        $this->post("/equipos/{$pc->id}/ubicacion", ['area' => 'Farmacia', 'sector' => 'Dispensa'])->assertSessionHasErrors('general');

        $this->assertSame('10.0.0.1', $pc->refresh()->ip);
        $this->assertDatabaseCount('equipo_movimientos', 0);
    }

    public function test_la_edicion_no_cambia_la_ubicacion_ni_la_ip(): void
    {
        $equipo = $this->router();

        $this->put("/equipos/{$equipo->id}", $this->datosRouter([
            'nombre' => 'Router nuevo', 'ip' => '10.9.9.9', 'area' => 'Farmacia', 'sector' => 'Dispensa', 'ubicacion_fisica' => '',
        ]))->assertSessionHasNoErrors();

        $equipo->refresh();
        $this->assertSame(['Router nuevo', '10.10.254.1', 'Guardia', 'Triage', 'Rack principal'], [
            $equipo->nombre, $equipo->ip, $equipo->area->nombre, $equipo->sector->nombre, $equipo->ubicacion_fisica,
        ]);
        $this->assertDatabaseMissing('areas', ['nombre' => 'Farmacia']);
        $this->assertSame(1, $equipo->movimientos()->count());
    }

    public function test_con_la_ip_ocupada_se_cambia_desde_el_deposito_y_vuelve(): void
    {
        $equipo = $this->router();
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 4'])->assertSessionHasNoErrors();
        $this->equipo(['nombre' => 'PC de guardia', 'ip' => '10.10.254.1']);
        $destino = ['area' => 'Guardia', 'sector' => 'Triage', 'ubicacion_fisica' => 'Rack 3'];

        $this->post("/equipos/{$equipo->id}/alta", $destino)->assertSessionHasErrors([
            'general' => 'Esa IP ya la usa «PC de guardia» (INF-0001). Cambiá la IP antes de volver a dar de alta.',
        ]);
        // La edición sigue andando: la IP no se revisa porque ahí no se cambia.
        $this->post('/equipos/verificar', $this->datosRouter(['id' => $equipo->id]))->assertSessionHasNoErrors();
        $this->put("/equipos/{$equipo->id}", $this->datosRouter(['nombre' => 'Router guardado']))->assertSessionHasNoErrors();

        $this->post("/equipos/{$equipo->id}/ip", ['ip' => '10.10.254.7'])->assertSessionHasNoErrors();
        $this->post("/equipos/{$equipo->id}/alta", $destino)->assertSessionHasNoErrors();

        $this->assertSame(
            [EquipoMovimiento::ALTA, EquipoMovimiento::IP, EquipoMovimiento::BAJA, EquipoMovimiento::INGRESO],
            $equipo->movimientos()->pluck('tipo')->all(),
        );
        $this->assertSame('Rack 3', $equipo->movimientos()->first()->ubicacion_fisica);
    }

    public function test_al_eliminar_un_area_el_traslado_queda_en_el_historial(): void
    {
        $equipo = $this->router();
        $area = $equipo->area;
        $this->administrador();

        $this->delete("/areas/{$area->id}", ['destino_area' => 'Farmacia', 'destino_sector' => 'Dispensa'])
            ->assertSessionHasNoErrors();

        $traslado = $equipo->movimientos()->first();
        $this->assertSame(
            [EquipoMovimiento::TRASLADO, 'Guardia', 'Triage', 'Farmacia', 'Dispensa', 'Rack principal'],
            [$traslado->tipo, $traslado->area_anterior, $traslado->sector_anterior, $traslado->area, $traslado->sector, $traslado->ubicacion_fisica],
        );
    }

    public function test_la_ficha_muestra_los_ultimos_cinco_y_el_total(): void
    {
        $equipo = $this->router();
        foreach (range(11, 16) as $n) {
            $this->post("/equipos/{$equipo->id}/ip", ['ip' => "10.10.254.$n"])->assertSessionHasNoErrors();
        }

        $this->get("/equipos-de-red/{$equipo->id}")->assertInertia(fn (Pagina $pagina) => $pagina
            ->has('equipo.movimientos', 5)
            ->where('equipo.movimientos_total', 7)
            ->where('equipo.movimientos.0.ip', '10.10.254.16')
        );
    }

    public function test_solo_un_administrador_elimina_definitivamente_un_equipo_de_red(): void
    {
        $equipo = $this->router();
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 4'])->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->create(['rol' => User::USUARIO]));
        $this->delete("/equipos/{$equipo->id}")->assertForbidden();
        $this->assertSame(2, $equipo->movimientos()->count());

        $this->actingAs(User::factory()->create(['rol' => User::ADMINISTRADOR]));
        $this->delete("/equipos/{$equipo->id}")->assertRedirect();

        $this->assertModelMissing($equipo);
        $this->assertDatabaseCount('equipo_movimientos', 0);
    }
}
