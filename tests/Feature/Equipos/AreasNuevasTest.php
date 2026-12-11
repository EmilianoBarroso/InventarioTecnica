<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Sector;

/** HU-36: crear áreas y sectores es solo del administrador; el usuario común elige de la lista. */
class AreasNuevasTest extends EquipoTestCase
{
    public function test_el_administrador_crea_un_area_con_su_sector(): void
    {
        $this->administrador();

        $this->post('/areas', ['area' => ' Neonatología ', 'sector' => 'Box 3'])->assertSessionHasNoErrors();

        $area = Area::where('nombre', 'Neonatología')->firstOrFail();
        $this->assertSame(['Box 3'], $area->sectores()->pluck('nombre')->all());
    }

    public function test_con_un_area_que_ya_existe_solo_suma_el_sector(): void
    {
        $this->ubicacion('Guardia', 'Triage');
        $this->administrador();

        $this->post('/areas', ['area' => 'GUARDIA', 'sector' => 'Box 3'])->assertSessionHasNoErrors();

        $this->assertSame(1, Area::count());
        $this->assertSame(['Box 3', 'Triage'], Area::first()->sectores()->orderBy('nombre')->pluck('nombre')->all());
    }

    public function test_el_sector_repetido_y_los_campos_vacios_dan_error(): void
    {
        $this->ubicacion('Guardia', 'Triage');
        $this->administrador();

        $this->post('/areas', ['area' => 'guardia', 'sector' => 'TRIAGE'])
            ->assertSessionHasErrors(['sector' => 'El sector «Triage» ya existe en «Guardia».']);
        $this->post('/areas', ['area' => ' ', 'sector' => ''])
            ->assertSessionHasErrors(['area' => 'Indicá el área.', 'sector' => 'Indicá el sector.']);
        $this->post('/areas', ['area' => str_repeat('a', 121), 'sector' => 'Box 3'])
            ->assertSessionHasErrors(['area' => 'Es demasiado largo (máximo 120 caracteres).']);

        $this->assertSame(1, Area::count());
        $this->assertSame(1, Sector::count());
    }

    public function test_el_usuario_comun_no_crea_areas(): void
    {
        $this->post('/areas', ['area' => 'Neonatología', 'sector' => 'Box 3'])->assertForbidden();

        $this->assertSame(0, Area::count());
    }

    public function test_tecnicos_manda_las_areas_para_el_formulario(): void
    {
        $this->ubicacion('Guardia', 'Triage');
        $this->administrador();

        $this->get('/tecnicos')->assertInertia(fn ($p) => $p
            ->where('ubicaciones.0.nombre', 'Guardia')
            ->where('ubicaciones.0.sectores.0.nombre', 'Triage')
            ->etc());
    }

    public function test_el_usuario_comun_da_de_alta_en_un_area_que_existe(): void
    {
        $this->ubicacion('Guardia', 'Triage');

        $this->post('/equipos', [...$this->datosPc(), 'area' => 'guardia', 'sector' => 'TRIAGE'])->assertSessionHasNoErrors();

        $this->assertSame('Triage', Equipo::firstOrFail()->sector->nombre);
    }

    public function test_el_usuario_comun_no_guarda_en_un_area_o_sector_que_no_existe(): void
    {
        $this->ubicacion('Guardia', 'Triage');

        $this->post('/equipos', [...$this->datosPc(), 'area' => 'Neonatología', 'sector' => 'Box 3'])
            ->assertSessionHasErrors(['area' => 'El área «Neonatología» no existe. Pedile al administrador que la agregue.'])
            ->assertSessionDoesntHaveErrors('sector');
        $this->post('/equipos', [...$this->datosPc(), 'area' => 'guardia', 'sector' => 'Box 3'])
            ->assertSessionHasErrors(['sector' => 'El sector «Box 3» no existe en «Guardia». Pedile al administrador que lo agregue.']);

        $this->assertSame(0, Equipo::count());
        $this->assertSame(1, Area::count());
        $this->assertSame(1, Sector::count());
    }

    public function test_el_usuario_comun_no_edita_un_equipo_hacia_un_area_que_no_existe(): void
    {
        $this->post('/equipos', $this->datosPc())->assertSessionHasNoErrors();
        $pc = Equipo::firstOrFail();

        $this->put("/equipos/{$pc->id}", [...$this->datosPc(), 'area' => 'Neonatología', 'sector' => 'Box 3'])
            ->assertSessionHasErrors(['area' => 'El área «Neonatología» no existe. Pedile al administrador que la agregue.']);

        $this->assertSame('Guardia', $pc->fresh()->area->nombre);
        $this->assertSame(1, Area::count());
    }

    public function test_el_usuario_comun_no_vuelve_del_deposito_a_un_area_que_no_existe(): void
    {
        $equipo = $this->equipo(['estado' => Equipo::BAJA, 'ip' => null]);

        $this->post("/equipos/{$equipo->id}/alta", ['area' => 'Neonatología', 'sector' => 'Box 3'])
            ->assertSessionHasErrors(['area' => 'El área «Neonatología» no existe. Pedile al administrador que la agregue.']);

        $this->assertTrue($equipo->fresh()->estaDeBaja());
    }

    public function test_el_usuario_comun_no_corrige_la_asignacion_de_un_telefono(): void
    {
        $guardia = $this->ubicacion('Guardia', 'Box 1', 'Triage');
        $telefono = $this->equipo([
            'tipo' => Equipo::TELEFONO, 'nombre' => 'Interno 2201', 'interno' => '2201', 'numero_inventario' => 'TEL-1',
            'marca' => 'Yealink', 'modelo' => 'T31P', 'ip' => '10.20.1.1', 'area_id' => $guardia->id,
            'sector_id' => $guardia->sectores()->where('nombre', 'Box 1')->value('id'),
        ]);

        $this->post("/equipos/{$telefono->id}/asignacion", ['area' => 'Guardia', 'sector' => 'Neonatos', 'interno' => '2201'])
            ->assertForbidden();

        $this->assertSame('Box 1', $telefono->fresh()->sector->nombre);
        $this->assertSame(0, Sector::where('nombre', 'Neonatos')->count());
    }

    public function test_el_usuario_comun_no_mueve_un_equipo_de_red_a_un_area_que_no_existe(): void
    {
        $guardia = $this->ubicacion('Guardia', 'Triage');
        $red = $this->equipo([
            'tipo' => Equipo::RED, 'clasificacion' => Equipo::CLASE_SWITCH, 'nombre' => 'Switch', 'numero_inventario' => 'SW-1',
            'ip' => '10.10.0.2', 'area_id' => $guardia->id, 'sector_id' => $guardia->sectores()->value('id'),
        ]);

        $this->post("/equipos/{$red->id}/ubicacion", ['area' => 'Neonatología', 'sector' => 'Box 3'])
            ->assertSessionHasErrors(['area' => 'El área «Neonatología» no existe. Pedile al administrador que la agregue.']);

        $this->assertSame('Guardia', $red->fresh()->area->nombre);
    }

    public function test_el_administrador_sigue_creando_un_area_nueva_desde_el_alta(): void
    {
        $this->administrador();

        $this->post('/equipos', [...$this->datosPc(), 'area' => 'Neonatología', 'sector' => 'Box 3'])->assertSessionHasNoErrors();

        $this->assertSame('Neonatología', Equipo::firstOrFail()->area->nombre);
        $this->assertSame('Box 3', Equipo::firstOrFail()->sector->nombre);
    }

    public function test_un_sector_demasiado_largo_no_se_crea(): void
    {
        $this->administrador();

        $this->post('/areas', ['area' => 'Guardia', 'sector' => str_repeat('a', 121)])
            ->assertSessionHasErrors(['sector' => 'Es demasiado largo (máximo 120 caracteres).']);

        $this->assertSame(0, Sector::count());
    }
}
