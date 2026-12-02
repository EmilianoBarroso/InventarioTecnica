<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Sector;
use App\Models\Toner;
use App\Services\Equipos\EquipoBase;
use App\Services\Equipos\ImpresoraService;
use App\Services\Equipos\PcService;
use App\Services\Equipos\RouterService;
use App\Services\Equipos\TelefonoService;

/** Reglas comunes a los cuatro equipos: área y sector, N.º de inventario e IP sin repetir, baja, alta, eliminar, fichas y listas. */
class ComunTest extends EquipoTestCase
{
    public function test_cada_tipo_tiene_su_service(): void
    {
        $this->assertInstanceOf(PcService::class, EquipoBase::para(Equipo::PC));
        $this->assertInstanceOf(ImpresoraService::class, EquipoBase::para(Equipo::IMPRESORA));
        $this->assertInstanceOf(TelefonoService::class, EquipoBase::para(Equipo::TELEFONO));
        $this->assertInstanceOf(RouterService::class, EquipoBase::para(Equipo::ROUTER));
    }

    public function test_el_area_se_reconoce_sin_importar_mayusculas_ni_tildes(): void
    {
        Area::create(['nombre' => 'Internación']);

        $this->post('/equipos', $this->datosPc(['area' => 'internacion']))->assertRedirect();

        $this->assertSame(1, Area::count());
        $this->assertSame('Internación', Equipo::first()->area->nombre);
    }

    public function test_el_sector_es_obligatorio(): void
    {
        $this->post('/equipos', $this->datosPc(['sector' => '  ']))
            ->assertSessionHasErrors(['sector' => 'Elegí el sector donde está el equipo.']);
        $this->assertDatabaseCount('equipos', 0);
    }

    public function test_el_sector_nuevo_se_crea_dentro_del_area_elegida(): void
    {
        $this->post('/equipos', $this->datosPc(['area' => 'Pediatría', 'sector' => 'Sala 1']))->assertRedirect();

        $pc = Equipo::first();
        $this->assertSame('Pediatría', $pc->area->nombre);
        $this->assertSame('Sala 1', $pc->sector->nombre);
        $this->assertSame($pc->area_id, $pc->sector->area_id);
    }

    public function test_el_mismo_sector_en_dos_areas_son_dos_sectores_distintos(): void
    {
        $this->post('/equipos', $this->datosPc(['area' => 'Guardia', 'sector' => 'Enfermería']))->assertRedirect();
        $this->post('/equipos', $this->datosPc([
            'numero_inventario' => 'INF-0003', 'ip' => '10.0.0.3', 'area' => 'Quirófano', 'sector' => 'Enfermería',
        ]))->assertRedirect();

        $this->assertSame(2, Sector::where('nombre', 'Enfermería')->count());
        $this->assertNotSame(Equipo::first()->sector_id, Equipo::latest('id')->first()->sector_id);
    }

    public function test_el_sector_se_reconoce_sin_importar_mayusculas_ni_tildes(): void
    {
        Area::create(['nombre' => 'Guardia'])->sectores()->create(['nombre' => 'Admisión']);

        $this->post('/equipos', $this->datosPc(['sector' => 'ADMISION']))->assertRedirect();

        $this->assertSame(1, Sector::count());
        $this->assertSame('Admisión', Equipo::first()->sector->nombre);
    }

    public function test_al_cambiar_de_area_el_equipo_queda_con_un_sector_de_la_nueva_area(): void
    {
        $this->post('/equipos', $this->datosPc())->assertRedirect();
        $pc = Equipo::first();

        $this->put("/equipos/{$pc->id}", $this->datosPc(['area' => 'Laboratorio', 'sector' => 'Química']))->assertRedirect();

        $pc->refresh();
        $this->assertSame('Laboratorio', $pc->area->nombre);
        $this->assertSame('Química', $pc->sector->nombre);
        $this->assertSame($pc->area_id, $pc->sector->area_id);
    }

    public function test_el_formulario_recibe_los_sectores_de_cada_area(): void
    {
        $guardia = Area::create(['nombre' => 'Guardia']);
        $guardia->sectores()->create(['nombre' => 'Triage']);
        $guardia->sectores()->create(['nombre' => 'Box 1']);
        Area::create(['nombre' => 'Farmacia']);

        $this->get('/pc/nuevo')->assertInertia(fn ($p) => $p
            ->where('ubicaciones.0.nombre', 'Farmacia')
            ->where('ubicaciones.0.sectores', [])
            ->where('ubicaciones.1.nombre', 'Guardia')
            ->where('ubicaciones.1.sectores.0.nombre', 'Box 1')
            ->where('ubicaciones.1.sectores.1.nombre', 'Triage')
            ->etc());
    }

    public function test_la_lista_y_el_historial_mandan_el_area_y_el_sector(): void
    {
        $guardia = Area::create(['nombre' => 'Guardia']);
        $pc = $this->equipo(['area_id' => $guardia->id, 'sector_id' => $guardia->sectores()->create(['nombre' => 'Triage'])->id]);
        $pc->mantenimientos()->create(['fecha' => now(), 'tipo' => 'preventivo', 'descripcion' => 'Limpieza', 'tecnico' => 'Ana']);

        $this->get('/pc')->assertInertia(fn ($p) => $p
            ->where('equipos.0.area', 'Guardia')
            ->where('equipos.0.sector', 'Triage')
            ->etc());
        $this->get('/pc/mantenimientos')->assertInertia(fn ($p) => $p
            ->where('mantenimientos.0.equipo.area', 'Guardia')
            ->where('mantenimientos.0.equipo.sector', 'Triage')
            ->etc());
        $this->get("/pc/{$pc->id}")->assertInertia(fn ($p) => $p
            ->where('equipo.sector', 'Triage')
            ->where('mantenimientos.0.equipo.sector', 'Triage')
            ->etc());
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
            'ip' => '10.0.0.1', 'area' => 'Guardia', 'sector' => 'Triage',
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
