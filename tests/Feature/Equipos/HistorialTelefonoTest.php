<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/** HU-27: el historial de los teléfonos (registro inicial, intervenciones, modificaciones y cambios de asignación). */
class HistorialTelefonoTest extends EquipoTestCase
{
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'tipo' => 'telefono', 'interno' => '2201', 'numero_inventario' => 'TEL-0001', 'marca' => 'Panasonic',
            'modelo' => 'KX-T7730', 'ip' => '10.20.1.1', 'area' => 'Guardia', 'sector' => 'Box 1',
        ];
    }

    private function telefono(array $cambios = []): Equipo
    {
        $this->post('/equipos', $this->datos($cambios))->assertSessionHasNoErrors();

        return Equipo::latest('id')->firstOrFail();
    }

    public function test_el_alta_deja_el_registro_inicial_con_area_interno_usuario_y_hora(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Jorge Pereyra']));
        $this->travelTo(now()->setTime(9, 10));

        $registro = $this->telefono()->movimientos()->sole();

        $this->assertSame(
            [EquipoMovimiento::INGRESO, 'Guardia', 'Box 1', '2201', 'Jorge Pereyra', '09:10'],
            [$registro->tipo, $registro->area, $registro->sector, $registro->interno, $registro->usuario, $registro->created_at->format('H:i')],
        );
    }

    public function test_registra_una_intervencion_tambien_en_el_deposito(): void
    {
        $telefono = $this->telefono();

        $this->post("/equipos/{$telefono->id}/intervencion", ['descripcion' => '  Se cambió el cable.  '])->assertSessionHasNoErrors();

        $registro = $telefono->movimientos()->first();
        $this->assertSame(
            [EquipoMovimiento::INTERVENCION, 'Se cambió el cable.', 'Guardia', '2201', null],
            [$registro->tipo, $registro->observaciones, $registro->area, $registro->interno, $registro->ubicacion],
        );

        $this->post("/equipos/{$telefono->id}/baja", ['ubicacion' => 'Estante 2']);
        $this->post("/equipos/{$telefono->id}/intervencion", ['descripcion' => 'Se probó.'])->assertSessionHasNoErrors();

        $this->assertSame('Estante 2', $telefono->movimientos()->first()->ubicacion);
    }

    public function test_la_intervencion_pide_que_se_hizo_y_es_solo_de_telefonos(): void
    {
        $telefono = $this->telefono();

        $this->post("/equipos/{$telefono->id}/intervencion", ['descripcion' => ' '])
            ->assertSessionHasErrors(['descripcion' => 'Contá qué se hizo.']);
        $this->post("/equipos/{$telefono->id}/intervencion", ['descripcion' => str_repeat('a', 301)])
            ->assertSessionHasErrors(['descripcion' => 'Es demasiado largo (máximo 300 caracteres).']);
        $this->post("/equipos/{$this->equipo()->id}/intervencion", ['descripcion' => 'Algo'])
            ->assertSessionHasErrors(['general' => 'Las intervenciones se registran solo en los teléfonos.']);

        $this->assertDatabaseCount('equipo_movimientos', 1);
    }

    public function test_editar_deja_la_modificacion_con_su_detalle(): void
    {
        $telefono = $this->telefono();

        $this->put("/equipos/{$telefono->id}", $this->datos(['modelo' => 'KX-TS500', 'ip' => '10.20.1.9']))->assertSessionHasNoErrors();

        $registro = $telefono->movimientos()->first();
        $this->assertSame(EquipoMovimiento::MODIFICACION, $registro->tipo);
        $this->assertSame('Modelo: KX-T7730 → KX-TS500 · IP: 10.20.1.1 → 10.20.1.9', $registro->cambios);
        $this->assertDatabaseCount('equipo_movimientos', 2);

        // Guardar sin cambiar nada no registra nada.
        $this->put("/equipos/{$telefono->id}", $this->datos(['modelo' => 'KX-TS500', 'ip' => '10.20.1.9']));
        $this->assertDatabaseCount('equipo_movimientos', 2);
    }

    public function test_cambiar_la_asignacion_al_editar_queda_con_lo_anterior_y_lo_nuevo(): void
    {
        $telefono = $this->telefono();

        $this->put("/equipos/{$telefono->id}", $this->datos(['sector' => 'Box 2', 'interno' => '2299']))->assertSessionHasNoErrors();

        $registro = $telefono->movimientos()->first();
        $this->assertSame(
            [EquipoMovimiento::TRASLADO, 'Box 1', 'Box 2', '2201', '2299'],
            [$registro->tipo, $registro->sector_anterior, $registro->sector, $registro->interno_anterior, $registro->interno],
        );
        $this->assertDatabaseCount('equipo_movimientos', 2);
    }

    public function test_la_baja_y_la_vuelta_llevan_area_e_interno(): void
    {
        $telefono = $this->telefono();

        $this->post("/equipos/{$telefono->id}/baja", ['ubicacion' => 'Estante 2']);
        $this->post("/equipos/{$telefono->id}/alta", ['area' => 'Quirófano', 'sector' => 'Sala 1'])->assertSessionHasNoErrors();

        [$vuelta, $baja] = $telefono->movimientos()->get()->all();
        $this->assertSame(['Guardia', '2201', 'Estante 2'], [$baja->area, $baja->interno, $baja->ubicacion]);
        $this->assertSame(['Quirófano', 'Sala 1', '2201', null], [$vuelta->area, $vuelta->sector, $vuelta->interno, $vuelta->ubicacion]);
    }

    public function test_al_eliminar_un_area_queda_el_traslado(): void
    {
        $telefono = $this->telefono();

        $this->delete("/areas/{$telefono->area_id}", ['destino_area' => 'Quirófano', 'destino_sector' => 'Sala 1'])
            ->assertSessionHasNoErrors();

        $registro = $telefono->movimientos()->first();
        $this->assertSame(
            [EquipoMovimiento::TRASLADO, 'Guardia', 'Quirófano', 'Sala 1', '2201'],
            [$registro->tipo, $registro->area_anterior, $registro->area, $registro->sector, $registro->interno],
        );
    }

    public function test_la_ficha_trae_el_historial_completo(): void
    {
        $telefono = $this->telefono();
        foreach (range(1, 6) as $n) {
            $this->post("/equipos/{$telefono->id}/intervencion", ['descripcion' => "Intervención $n"]);
        }

        $this->get("/telefonos/{$telefono->id}")->assertInertia(fn (Assert $page) => $page
            ->has('equipo.movimientos', 7)
            ->where('equipo.movimientos.0.observaciones', 'Intervención 6')
            ->where('equipo.movimientos.0.interno', '2201'));
    }

    public function test_el_historial_general_trae_solo_los_registros_de_los_telefonos(): void
    {
        $this->telefono();
        $this->telefono(['interno' => '2202', 'numero_inventario' => 'TEL-0002', 'ip' => '10.20.1.2']);
        $this->post("/equipos/{$this->equipo()->id}/baja", ['ubicacion' => 'Estante 1']);

        $this->get('/telefonos/historial')->assertInertia(fn (Assert $page) => $page
            ->component('equipos/HistorialTelefonos')
            ->has('movimientos', 2)
            ->has('telefonos', 2)
            ->where('movimientos.0.interno', '2202'));
    }

    public function test_los_telefonos_no_tienen_pantalla_de_mantenimientos(): void
    {
        $this->get('/telefonos/mantenimientos')->assertNotFound();
    }
}
