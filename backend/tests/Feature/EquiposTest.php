<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Toner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquiposTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function equipo(array $datos = []): Equipo
    {
        return Equipo::create($datos + [
            'tipo' => Equipo::PC, 'nombre' => 'PC de prueba', 'numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1',
            'version_windows' => 'Windows 11 Pro', 'estado' => Equipo::ALTA,
            'area_id' => Area::firstOrCreate(['nombre' => 'Guardia'])->id,
        ]);
    }

    private function datosPc(array $cambios = []): array
    {
        return $cambios + [
            'tipo' => 'pc', 'nombre' => 'PC nueva', 'numero_inventario' => 'inf-0002', 'ip' => '10.0.0.2',
            'version_windows' => 'Windows 11 Pro', 'area' => 'Guardia',
            'componentes' => [['tipo' => 'Procesador', 'nombre' => 'Core i5', 'marca' => 'Intel', 'modelo' => '12500']],
        ];
    }

    public function test_da_de_alta_una_pc_con_sus_componentes(): void
    {
        $this->equipo();

        $this->post('/equipos', $this->datosPc())->assertRedirect();

        $pc = Equipo::where('numero_inventario', 'INF-0002')->firstOrFail(); // el N.º se guarda en mayúsculas
        $this->assertSame('alta', $pc->estado);
        $this->assertSame('Guardia', $pc->area->nombre);
        $this->assertSame(1, Area::count(), 'el área existente se reutiliza');
        $this->assertSame('Intel', $pc->componentes->first()->marca);
    }

    public function test_el_area_se_reconoce_sin_importar_mayusculas_ni_tildes(): void
    {
        Area::create(['nombre' => 'Internación']);

        $this->post('/equipos', $this->datosPc(['area' => 'internacion']))->assertRedirect();

        $this->assertSame(1, Area::count());
        $this->assertSame('Internación', Equipo::first()->area->nombre);
    }

    public function test_valida_los_campos_obligatorios_con_los_mensajes_del_front(): void
    {
        $this->post('/equipos', ['tipo' => 'pc', 'componentes' => [['tipo' => 'Procesador', 'marca' => '']]])
            ->assertSessionHasErrors([
                'nombre' => 'Indicá un nombre para reconocer la PC.',
                'numero_inventario' => 'Indicá el número de inventario.',
                'ip' => 'Indicá la IP del equipo.',
                'version_windows' => 'Indicá la versión de Windows.',
                'area' => 'Elegí el área donde está el equipo.',
                'componentes.0.marca' => 'Indicá la marca.',
            ]);
    }

    public function test_rechaza_una_ip_mal_escrita(): void
    {
        $this->post('/equipos', $this->datosPc(['ip' => '10.0.0.300']))
            ->assertSessionHasErrors(['ip' => 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.']);
    }

    public function test_el_numero_de_inventario_y_la_ip_no_se_repiten_entre_tipos(): void
    {
        $this->equipo();

        $this->post('/equipos', $this->datosPc(['numero_inventario' => 'inf-0001', 'ip' => '10.0.0.1']))
            ->assertSessionHasErrors([
                'numero_inventario' => 'Ese número ya lo tiene «PC de prueba».',
                'ip' => 'Esa IP ya la usa «PC de prueba» (INF-0001).',
            ]);

        $this->post('/equipos', [
            'tipo' => 'router', 'nombre' => 'Router', 'numero_inventario' => 'RTR-1', 'marca' => 'TP-Link', 'modelo' => 'ER605',
            'ip' => '10.0.0.1', 'area' => 'Guardia',
        ])->assertSessionHasErrors(['ip']);
    }

    public function test_el_nombre_si_puede_repetirse(): void
    {
        $this->equipo();

        $this->post('/equipos', $this->datosPc(['nombre' => 'PC de prueba']))->assertSessionHasNoErrors();
    }

    public function test_verificar_avisa_de_duplicados_antes_de_seguir(): void
    {
        $this->equipo();

        $this->post('/equipos/verificar', ['tipo' => 'pc', 'numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1'])
            ->assertSessionHasErrors(['numero_inventario', 'ip']);
        $this->post('/equipos/verificar', ['tipo' => 'pc', 'numero_inventario' => 'INF-0005', 'ip' => '10.0.0.5'])
            ->assertSessionHasNoErrors();
    }

    public function test_dar_de_baja_libera_la_ip_pero_no_el_numero_de_inventario(): void
    {
        $pc = $this->equipo();
        $this->post("/equipos/{$pc->id}/baja", ['fecha' => now()->toDateString(), 'motivo' => 'Obsolescencia'])->assertSessionHasNoErrors();
        $this->assertTrue($pc->fresh()->estaDeBaja());

        $this->post('/equipos', $this->datosPc(['numero_inventario' => 'INF-0002', 'ip' => '10.0.0.1']))->assertSessionHasNoErrors();
        $this->post('/equipos', $this->datosPc(['numero_inventario' => 'INF-0001', 'ip' => '10.0.0.9']))
            ->assertSessionHasErrors(['numero_inventario']);
    }

    public function test_la_baja_pide_motivo_y_una_fecha_valida(): void
    {
        $pc = $this->equipo();

        $this->post("/equipos/{$pc->id}/baja", ['fecha' => now()->toDateString(), 'motivo' => ''])
            ->assertSessionHasErrors(['motivo' => 'Indicá el motivo de la baja.']);
        $this->post("/equipos/{$pc->id}/baja", ['fecha' => now()->addDay()->toDateString(), 'motivo' => 'X'])
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser posterior a hoy.']);
        $this->post("/equipos/{$pc->id}/baja", ['fecha' => now()->subYear()->toDateString(), 'motivo' => 'X'])
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser anterior al alta del equipo.']);
    }

    public function test_no_se_vuelve_a_dar_de_alta_si_otro_equipo_ya_usa_su_ip(): void
    {
        $viejo = $this->equipo();
        $this->post("/equipos/{$viejo->id}/baja", ['fecha' => now()->toDateString(), 'motivo' => 'X']);
        $this->equipo(['numero_inventario' => 'INF-0002', 'nombre' => 'Otra', 'ip' => '10.0.0.1']);

        $this->post("/equipos/{$viejo->id}/alta")->assertSessionHasErrors('general');
        $this->assertTrue($viejo->fresh()->estaDeBaja());
    }

    public function test_reparacion_solo_para_pc_de_alta_y_vuelve_con_marcar_reparada(): void
    {
        $pc = $this->equipo();
        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => ''])
            ->assertSessionHasErrors(['motivo' => 'Contá qué le pasa.']);

        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'No enciende'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($pc->fresh()->estaEnReparacion());
        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'X'])
            ->assertSessionHasErrors(['fecha' => 'Esa PC ya está en reparación.']);

        $this->delete("/equipos/{$pc->id}/reparacion")->assertSessionHasNoErrors();
        $this->assertSame('alta', $pc->fresh()->estado);
        $this->assertNull($pc->fresh()->motivo_reparacion);

        $impresora = $this->equipo(['tipo' => Equipo::IMPRESORA, 'numero_inventario' => 'IMP-1', 'ip' => null, 'marca' => 'HP', 'modelo' => 'X']);
        $this->post("/equipos/{$impresora->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'X'])
            ->assertSessionHasErrors(['fecha' => 'Solo las PC pueden estar en reparación.']);
    }

    public function test_editar_conserva_el_estado_y_reemplaza_los_componentes(): void
    {
        $pc = $this->equipo();
        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => 'Muy lenta']);

        $this->put("/equipos/{$pc->id}", $this->datosPc(['nombre' => 'Renombrada', 'numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1']))
            ->assertSessionHasNoErrors();

        $pc->refresh();
        $this->assertSame('Renombrada', $pc->nombre);
        $this->assertSame('reparacion', $pc->estado);
        $this->assertCount(1, $pc->componentes);
    }

    public function test_el_telefono_ip_pide_ip_y_el_analogico_no(): void
    {
        $base = ['tipo' => 'telefono', 'interno' => '2201', 'numero_inventario' => 'TEL-1', 'area' => 'Guardia'];

        $this->post('/equipos', $base + ['tipo_telefono' => 'ip'])->assertSessionHasErrors(['ip']);
        $this->post('/equipos', $base + ['tipo_telefono' => 'analogico', 'ip' => '10.1.1.1'])->assertSessionHasNoErrors();

        $telefono = Equipo::where('numero_inventario', 'TEL-1')->first();
        $this->assertSame('Interno 2201', $telefono->nombre);
        $this->assertNull($telefono->ip, 'un teléfono analógico no guarda IP');
        $this->post('/equipos', $base + ['numero_inventario' => 'TEL-2', 'tipo_telefono' => 'analogico'])
            ->assertSessionHasErrors(['interno' => 'Ese interno ya lo tiene el teléfono N.º TEL-1.']);
    }

    public function test_eliminar_borra_tambien_sus_mantenimientos_y_componentes(): void
    {
        $pc = $this->equipo();
        $pc->componentes()->create(['tipo' => 'Disco', 'marca' => 'WD']);
        $pc->mantenimientos()->create(['fecha' => now(), 'tipo' => 'preventivo', 'descripcion' => 'Limpieza', 'tecnico' => 'Ana']);

        $this->delete("/equipos/{$pc->id}")->assertRedirect('/pc');

        $this->assertDatabaseCount('equipos', 0);
        $this->assertDatabaseCount('componentes', 0);
        $this->assertDatabaseCount('mantenimientos', 0);
    }

    public function test_la_ficha_solo_existe_en_la_seccion_de_su_tipo(): void
    {
        $pc = $this->equipo();

        $this->get("/pc/{$pc->id}")->assertOk();
        $this->get("/impresoras/{$pc->id}")->assertNotFound();
        $this->get('/pc/9999')->assertNotFound();
    }

    public function test_la_lista_manda_los_equipos_con_la_forma_que_usan_las_pantallas(): void
    {
        $this->equipo();
        $toner = Toner::create(['marca' => 'HP', 'modelo' => 'CF258A', 'cantidad' => 2, 'minimo' => 1]);
        $this->equipo([
            'tipo' => Equipo::IMPRESORA, 'numero_inventario' => 'IMP-1', 'ip' => null, 'marca' => 'HP', 'modelo' => 'X',
            'toner_id' => $toner->id,
        ]);

        $this->get('/pc')->assertInertia(fn ($p) => $p
            ->component('equipos/ListadoEquipos')
            ->where('tipo', 'pc')
            ->has('equipos', 1)
            ->where('equipos.0.area', 'Guardia')
            ->where('equipos.0.estado', 'alta')
            ->where('equipos.0.fecha_baja', '')
            ->etc());
        $this->get('/impresoras')->assertInertia(fn ($p) => $p
            ->where('equipos.0.toner.modelo', 'CF258A')
            ->where('equipos.0.ip', '')
            ->etc());
    }
}
