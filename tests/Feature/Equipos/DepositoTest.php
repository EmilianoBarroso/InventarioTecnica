<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Pagina;

/** El Depósito: los equipos de baja salen de la lista de su tipo y se ven todos juntos en `/deposito`. */
class DepositoTest extends EquipoTestCase
{
    private function enDeposito(array $datos = []): Equipo
    {
        return $this->equipo($datos + [
            'estado' => Equipo::BAJA, 'fecha_baja' => '2026-11-10', 'motivo_baja' => 'Obsolescencia',
        ]);
    }

    public function test_el_deposito_trae_los_de_baja_de_los_cuatro_tipos_con_la_baja_mas_reciente_primero(): void
    {
        $sector = Area::firstOrCreate(['nombre' => 'Guardia'])->sectores()->create(['nombre' => 'Triage']);
        $this->equipo(['numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1']);
        $this->equipo(['numero_inventario' => 'INF-0002', 'ip' => '10.0.0.2', 'estado' => Equipo::REPARACION]);

        foreach (Equipo::TIPOS as $i => $tipo) {
            $this->enDeposito([
                'tipo' => $tipo, 'nombre' => "Equipo $tipo", 'numero_inventario' => "DEP-$i", 'ip' => null,
                'sector_id' => $sector->id, 'fecha_baja' => '2026-11-1'.$i,
            ]);
        }

        $this->get('/deposito')->assertOk()->assertInertia(fn (Pagina $pagina) => $pagina
            ->component('Deposito')
            ->has('equipos', 4)
            ->where('equipos.0.tipo', Equipo::RED)
            ->where('equipos.3.tipo', Equipo::PC)
            ->where('equipos.0.area', 'Guardia')
            ->where('equipos.0.sector', 'Triage')
            ->where('equipos.0.motivo_baja', 'Obsolescencia')
            ->where('equipos.0.fecha_baja', '2026-11-13')
        );
    }

    public function test_la_lista_de_cada_tipo_no_trae_los_de_baja_y_dice_cuantos_hay_en_el_deposito(): void
    {
        $this->equipo(['numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1']);
        $this->equipo(['numero_inventario' => 'INF-0002', 'ip' => '10.0.0.2', 'estado' => Equipo::REPARACION]);
        $this->enDeposito(['numero_inventario' => 'INF-0003', 'ip' => null]);
        $this->enDeposito(['tipo' => Equipo::RED, 'numero_inventario' => 'RED-0001', 'ip' => null]);

        $this->get('/pc')->assertInertia(fn (Pagina $pagina) => $pagina
            ->has('equipos', 2)
            ->where('enDeposito', 1)
            // La ventana de mantenimiento sigue sugiriendo lo cargado en todas las PC.
            ->has('pcs', 3)
        );
        $this->get('/equipos-de-red')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 0)->where('enDeposito', 1));
        $this->get('/impresoras')->assertInertia(fn (Pagina $pagina) => $pagina->where('enDeposito', 0));
    }

    public function test_el_alta_sigue_viendo_los_de_baja_porque_su_numero_de_inventario_no_se_libera(): void
    {
        $this->enDeposito(['numero_inventario' => 'INF-0002', 'ip' => null]);

        $this->get('/pc/nuevo')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 1));
        $this->post('/equipos/verificar', $this->datosPc())->assertSessionHasErrors('numero_inventario');
    }

    public function test_al_dar_de_alta_desde_el_deposito_vuelve_a_la_lista_de_su_tipo(): void
    {
        $equipo = $this->enDeposito(['ip' => null]);

        $this->from('/deposito')->post("/equipos/{$equipo->id}/alta", $this->conUbicacion(['area' => 'Guardia', 'sector' => 'Triage']))
            ->assertRedirect('/deposito')->assertSessionHasNoErrors();

        $this->get('/deposito')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 0));
        $this->get('/pc')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 1)->where('enDeposito', 0));
    }

    public function test_la_baja_pide_la_ubicacion_y_limita_el_largo_de_los_textos(): void
    {
        $equipo = $this->equipo();

        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => '  '])
            ->assertSessionHasErrors(['ubicacion' => 'Indicá la ubicación física dentro del Depósito.']);
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => str_repeat('a', 121), 'observaciones' => str_repeat('a', 301)])
            ->assertSessionHasErrors([
                'ubicacion' => 'Es demasiado largo (máximo 120 caracteres).',
                'observaciones' => 'Es demasiado largo (máximo 300 caracteres).',
            ]);

        $this->assertFalse($equipo->fresh()->estaDeBaja());
        $this->assertDatabaseCount('equipo_movimientos', 0);
    }

    public function test_la_baja_registra_sola_la_fecha_y_el_usuario_y_queda_como_movimiento(): void
    {
        $usuario = User::factory()->create(['name' => 'Jorge Pereyra']);
        $equipo = $this->equipo([
            'estado' => Equipo::REPARACION, 'fecha_reparacion' => '2026-11-01', 'motivo_reparacion' => 'No enciende',
        ]);

        $this->actingAs($usuario)->post("/equipos/{$equipo->id}/baja", [
            'ubicacion' => ' Estante 3, caja 2 ', 'observaciones' => 'Quedó sin soporte.',
            'fecha' => '2020-01-01', 'motivo' => 'Se ignora',
        ])->assertSessionHasNoErrors();

        $equipo->refresh();
        $this->assertTrue($equipo->estaDeBaja());
        $this->assertSame(now()->toDateString(), $equipo->fecha_baja->toDateString());
        $this->assertSame('Estante 3, caja 2', $equipo->ubicacion_deposito);
        $this->assertSame('Quedó sin soporte.', $equipo->observacion_baja);
        $this->assertNull($equipo->motivo_baja);
        $this->assertNull($equipo->fecha_reparacion);

        $movimiento = $equipo->movimientos()->sole();
        $this->assertSame(
            [EquipoMovimiento::BAJA, now()->toDateString(), 'Estante 3, caja 2', 'Quedó sin soporte.', $usuario->id, 'Jorge Pereyra'],
            [
                $movimiento->tipo, $movimiento->fecha->toDateString(), $movimiento->ubicacion, $movimiento->observaciones,
                $movimiento->user_id, $movimiento->usuario,
            ],
        );

        // Si el usuario se elimina, su nombre se conserva.
        $this->actingAs(User::factory()->create());
        $usuario->delete();
        $this->assertSame([null, 'Jorge Pereyra'], [$movimiento->fresh()->user_id, $movimiento->fresh()->usuario]);
    }

    public function test_un_equipo_del_deposito_no_se_da_de_baja_otra_vez(): void
    {
        $equipo = $this->equipo();
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 1']);

        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 2'])
            ->assertSessionHasErrors(['general' => 'Ese equipo ya está en el Depósito.']);

        $this->assertSame('Estante 1', $equipo->fresh()->ubicacion_deposito);
        $this->assertDatabaseCount('equipo_movimientos', 1);
    }

    public function test_el_deposito_dice_donde_esta_cada_equipo_y_quien_lo_dio_de_baja(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Jorge Pereyra']));
        // Una baja vieja: sin ubicación ni usuario.
        $viejo = $this->enDeposito(['numero_inventario' => 'INF-0009', 'ip' => null, 'fecha_baja' => '2020-01-01']);
        $viejo->movimientos()->create(['tipo' => EquipoMovimiento::BAJA, 'fecha' => '2020-01-01', 'usuario' => 'Sin registrar']);
        $nuevo = $this->equipo();
        $this->post("/equipos/{$nuevo->id}/baja", ['ubicacion' => 'Armario 1']);

        $this->get('/deposito')->assertInertia(fn (Pagina $pagina) => $pagina
            ->where('equipos.0.ubicacion_deposito', 'Armario 1')
            ->where('equipos.0.responsable_baja', 'Jorge Pereyra')
            ->where('equipos.1.ubicacion_deposito', '')
            ->where('equipos.1.responsable_baja', '')
        );
    }

    public function test_la_ficha_muestra_los_ultimos_cinco_movimientos_y_cuantos_hay(): void
    {
        $equipo = $this->enDeposito(['ip' => null, 'ubicacion_deposito' => 'Estante 7']);
        foreach (range(1, 7) as $n) {
            $equipo->movimientos()->create([
                'tipo' => $n === 1 ? EquipoMovimiento::BAJA : EquipoMovimiento::UBICACION,
                'fecha' => "2026-11-0$n", 'ubicacion' => "Estante $n", 'usuario' => $n === 1 ? 'Ignacio Bustos' : 'Jorge Pereyra',
            ]);
        }

        $this->get("/pc/{$equipo->id}")->assertInertia(fn (Pagina $pagina) => $pagina
            ->has('equipo.movimientos', 5)
            ->where('equipo.movimientos_total', 7)
            ->where('equipo.movimientos.0.ubicacion', 'Estante 7')
            ->where('equipo.movimientos.0.fecha', '2026-11-07')
            ->where('equipo.movimientos.4.ubicacion', 'Estante 3')
            // Quién dio de baja, aunque después haya otros movimientos.
            ->where('equipo.responsable_baja', 'Ignacio Bustos')
        );
    }

    public function test_cada_cambio_de_ubicacion_es_un_movimiento_nuevo_a_nombre_de_quien_lo_hace(): void
    {
        $equipo = $this->equipo();
        $this->actingAs(User::factory()->create(['name' => 'Ignacio Bustos']));
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 1', 'observaciones' => 'Sin soporte.']);
        $usuario = User::factory()->create(['name' => 'Jorge Pereyra']);

        $this->travel(3)->days();
        $this->actingAs($usuario)->from('/deposito')->post("/equipos/{$equipo->id}/ubicacion-deposito", [
            'ubicacion' => ' Armario 2 ', 'observaciones' => 'Se reordenó.', 'fecha' => '2020-01-01',
        ])->assertRedirect('/deposito')->assertSessionHasNoErrors();

        $equipo->refresh();
        $this->assertSame('Armario 2', $equipo->ubicacion_deposito);
        // La baja sigue como estaba: su fecha y sus observaciones.
        $this->assertTrue($equipo->estaDeBaja());
        $this->assertSame(now()->subDays(3)->toDateString(), $equipo->fecha_baja->toDateString());
        $this->assertSame('Sin soporte.', $equipo->observacion_baja);

        $this->assertSame(
            [
                [EquipoMovimiento::UBICACION, now()->toDateString(), 'Armario 2', 'Se reordenó.', 'Jorge Pereyra'],
                [EquipoMovimiento::BAJA, now()->subDays(3)->toDateString(), 'Estante 1', 'Sin soporte.', 'Ignacio Bustos'],
            ],
            $equipo->movimientos->map(fn ($m) => [$m->tipo, $m->fecha->toDateString(), $m->ubicacion, $m->observaciones, $m->usuario])->all(),
        );
        $this->assertSame($usuario->id, $equipo->movimientos->first()->user_id);
        $this->get("/pc/{$equipo->id}")->assertInertia(fn (Pagina $pagina) => $pagina
            ->where('equipo.ubicacion_deposito', 'Armario 2')
            ->where('equipo.responsable_baja', 'Ignacio Bustos')
            ->where('equipo.movimientos_total', 2)
        );
    }

    public function test_el_cambio_de_ubicacion_pide_una_distinta_de_la_actual_y_limita_el_largo(): void
    {
        $equipo = $this->equipo();
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Depósito norte']);
        $ruta = "/equipos/{$equipo->id}/ubicacion-deposito";

        $this->post($ruta, ['ubicacion' => ' '])
            ->assertSessionHasErrors(['ubicacion' => 'Indicá la ubicación física dentro del Depósito.']);
        // La misma, aunque cambien las mayúsculas o las tildes.
        $this->post($ruta, ['ubicacion' => ' deposito NORTE '])
            ->assertSessionHasErrors(['ubicacion' => 'Es la misma ubicación que tiene ahora.']);
        $this->post($ruta, ['ubicacion' => str_repeat('a', 121), 'observaciones' => str_repeat('a', 301)])
            ->assertSessionHasErrors([
                'ubicacion' => 'Es demasiado largo (máximo 120 caracteres).',
                'observaciones' => 'Es demasiado largo (máximo 300 caracteres).',
            ]);

        $this->assertSame('Depósito norte', $equipo->fresh()->ubicacion_deposito);
        $this->assertDatabaseCount('equipo_movimientos', 1);
    }

    public function test_una_baja_vieja_sin_ubicacion_puede_cargarla(): void
    {
        $equipo = $this->enDeposito(['ip' => null]);

        $this->post("/equipos/{$equipo->id}/ubicacion-deposito", ['ubicacion' => 'Estante 4'])->assertSessionHasNoErrors();

        $this->assertSame('Estante 4', $equipo->fresh()->ubicacion_deposito);
        $this->assertSame('Obsolescencia', $equipo->fresh()->motivo_baja);
    }

    public function test_no_se_cambia_la_ubicacion_de_un_equipo_que_no_esta_en_el_deposito(): void
    {
        $equipo = $this->equipo();

        $this->post("/equipos/{$equipo->id}/ubicacion-deposito", ['ubicacion' => 'Estante 1'])
            ->assertSessionHasErrors(['general' => 'Ese equipo no está en el Depósito.']);

        $this->assertNull($equipo->fresh()->ubicacion_deposito);
        $this->assertDatabaseCount('equipo_movimientos', 0);
    }

    public function test_al_volver_a_dar_de_alta_se_vacia_la_ubicacion_y_los_movimientos_se_conservan(): void
    {
        $equipo = $this->equipo();
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 1']);

        $this->post("/equipos/{$equipo->id}/alta", $this->conUbicacion(['area' => 'Guardia', 'sector' => 'Triage']))->assertSessionHasNoErrors();

        $this->assertNull($equipo->fresh()->ubicacion_deposito);
        $this->assertDatabaseCount('equipo_movimientos', 2);
    }

    public function test_para_volver_del_deposito_hay_que_indicar_el_area_y_el_sector(): void
    {
        $equipo = $this->equipo();
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 1']);
        $ruta = "/equipos/{$equipo->id}/alta";

        $this->post($ruta, ['area' => ' '])->assertSessionHasErrors([
            'area' => 'Elegí el área donde está el equipo.',
            'sector' => 'Elegí el sector donde está el equipo.',
        ]);
        $this->post($ruta, ['area' => str_repeat('a', 121), 'sector' => str_repeat('a', 121)])->assertSessionHasErrors([
            'area' => 'Es demasiado largo (máximo 120 caracteres).',
            'sector' => 'Es demasiado largo (máximo 120 caracteres).',
        ]);

        $this->assertTrue($equipo->fresh()->estaDeBaja());
        $this->assertDatabaseCount('equipo_movimientos', 1);
    }

    public function test_al_volver_queda_en_el_lugar_indicado_y_la_vuelta_es_un_movimiento(): void
    {
        $equipo = $this->equipo();
        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 1', 'observaciones' => 'Sin soporte.']);
        // El área «Laboratorio» y el sector «Química» no existían: como es el administrador, se crean.
        $usuario = User::factory()->administrador()->create(['name' => 'Jorge Pereyra']);

        $this->travel(2)->days();
        $this->actingAs($usuario)->post("/equipos/{$equipo->id}/alta", [
            'area' => ' Laboratorio ', 'sector' => 'Química', 'fecha' => '2020-01-01',
        ])->assertSessionHasNoErrors();

        $equipo->refresh();
        $this->assertSame(Equipo::ALTA, $equipo->estado);
        $this->assertSame(['Laboratorio', 'Química'], [$equipo->area->nombre, $equipo->sector->nombre]);
        $this->assertSame($equipo->area_id, $equipo->sector->area_id);
        $this->assertSame(
            [null, null, null, null],
            [$equipo->fecha_baja, $equipo->motivo_baja, $equipo->observacion_baja, $equipo->ubicacion_deposito],
        );

        $vuelta = $equipo->movimientos->first();
        $this->assertSame(
            [EquipoMovimiento::ALTA, now()->toDateString(), null, 'Laboratorio', 'Química', null, $usuario->id, 'Jorge Pereyra'],
            [
                $vuelta->tipo, $vuelta->fecha->toDateString(), $vuelta->ubicacion, $vuelta->area, $vuelta->sector,
                $vuelta->observaciones, $vuelta->user_id, $vuelta->usuario,
            ],
        );
        $this->get("/pc/{$equipo->id}")->assertInertia(fn (Pagina $pagina) => $pagina
            ->where('equipo.movimientos_total', 2)
            ->where('equipo.movimientos.0.tipo', EquipoMovimiento::ALTA)
            ->where('equipo.movimientos.0.sector', 'Química')
            ->where('equipo.movimientos.1.ubicacion', 'Estante 1')
        );
    }

    public function test_al_volver_se_usa_el_area_y_el_sector_que_ya_existen(): void
    {
        $area = Area::create(['nombre' => 'Laboratorio']);
        $sector = $area->sectores()->create(['nombre' => 'Química']);
        $equipo = $this->enDeposito(['ip' => null]);

        $this->post("/equipos/{$equipo->id}/alta", ['area' => 'laboratorio', 'sector' => 'quimica'])->assertSessionHasNoErrors();

        $this->assertSame([$area->id, $sector->id], [$equipo->fresh()->area_id, $equipo->fresh()->sector_id]);
        // El movimiento guarda los nombres como están escritos.
        $this->assertSame(['Laboratorio', 'Química'], [$equipo->movimientos()->first()->area, $equipo->movimientos()->first()->sector]);
    }

    public function test_un_telefono_no_vuelve_si_otro_ya_usa_su_interno(): void
    {
        $viejo = $this->enDeposito(['tipo' => Equipo::TELEFONO, 'numero_inventario' => 'TEL-0001', 'ip' => null, 'interno' => '2201']);
        $this->equipo(['tipo' => Equipo::TELEFONO, 'numero_inventario' => 'TEL-0002', 'ip' => null, 'interno' => '2201']);

        $this->post("/equipos/{$viejo->id}/alta", ['area' => 'Guardia', 'sector' => 'Triage'])->assertSessionHasErrors([
            'interno' => 'Ese interno ya lo tiene el teléfono N.º TEL-0002: indicá otro.',
        ]);

        $this->assertTrue($viejo->fresh()->estaDeBaja());
    }

    public function test_un_equipo_que_no_esta_en_el_deposito_no_vuelve(): void
    {
        $equipo = $this->equipo();

        $this->post("/equipos/{$equipo->id}/alta", $this->conUbicacion(['area' => 'Laboratorio', 'sector' => 'Química']))
            ->assertSessionHasErrors(['general' => 'Ese equipo no está en el Depósito.']);

        $this->assertSame('Guardia', $equipo->fresh()->area->nombre);
        $this->assertDatabaseCount('equipo_movimientos', 0);
    }

    public function test_las_pantallas_desde_las_que_se_vuelve_reciben_las_ubicaciones(): void
    {
        $equipo = $this->enDeposito(['ip' => null]);

        foreach (['/deposito', "/pc/{$equipo->id}", '/pc/mantenimientos'] as $ruta) {
            $this->get($ruta)->assertInertia(fn (Pagina $pagina) => $pagina->where('ubicaciones.0.nombre', 'Guardia'));
        }
    }

    public function test_un_usuario_comun_no_elimina_definitivamente(): void
    {
        $equipo = $this->enDeposito();

        $this->delete("/equipos/{$equipo->id}")->assertForbidden();

        $this->assertModelExists($equipo);
    }

    public function test_el_administrador_no_elimina_un_equipo_que_no_esta_en_el_deposito(): void
    {
        $this->actingAs(User::factory()->administrador()->create());
        $activo = $this->equipo();
        $enReparacion = $this->equipo(['numero_inventario' => 'INF-0002', 'ip' => '10.0.0.2', 'estado' => Equipo::REPARACION]);

        foreach ([$activo, $enReparacion] as $equipo) {
            $this->delete("/equipos/{$equipo->id}")->assertSessionHasErrors([
                'general' => 'Primero hay que darlo de baja: solo se eliminan definitivamente los equipos del Depósito.',
            ]);
            $this->assertModelExists($equipo);
        }
    }

    public function test_el_administrador_elimina_definitivamente_un_equipo_de_cualquier_tipo_del_deposito(): void
    {
        $this->actingAs(User::factory()->administrador()->create());

        foreach (Equipo::TIPOS as $i => $tipo) {
            $equipo = $this->enDeposito(['tipo' => $tipo, 'numero_inventario' => "DEP-$i", 'ip' => null]);

            $this->delete("/equipos/{$equipo->id}")->assertSessionHasNoErrors();

            $this->assertModelMissing($equipo);
        }
    }

    public function test_al_eliminar_desde_el_deposito_se_vuelve_a_la_misma_vista_y_desde_la_ficha_al_deposito(): void
    {
        $this->actingAs(User::factory()->administrador()->create());
        $uno = $this->enDeposito(['ip' => null]);
        $otro = $this->enDeposito(['numero_inventario' => 'INF-0002', 'ip' => null]);

        $this->from('/deposito?tipo=pc&q=prueba')->delete("/equipos/{$uno->id}")->assertRedirect('/deposito?tipo=pc&q=prueba');
        $this->from("/pc/{$otro->id}")->delete("/equipos/{$otro->id}")->assertRedirect('/deposito');
    }

    public function test_un_equipo_dado_de_baja_desde_su_ficha_se_puede_eliminar(): void
    {
        $this->actingAs(User::factory()->administrador()->create());
        $equipo = $this->equipo();

        $this->post("/equipos/{$equipo->id}/baja", ['ubicacion' => 'Estante 1'])->assertSessionHasNoErrors();
        $this->delete("/equipos/{$equipo->id}")->assertSessionHasNoErrors();

        $this->assertModelMissing($equipo);
    }
}
