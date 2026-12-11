<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Sector;

/** Eliminar áreas y sectores: solo si no tienen equipos (ni de alta ni de baja). */
class UbicacionTest extends EquipoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->administrador();
    }

    public function test_un_area_sin_equipos_se_elimina_con_sus_sectores(): void
    {
        $area = Area::create(['nombre' => 'Pediatría']);
        $area->sectores()->create(['nombre' => 'Sala 1']);
        $area->sectores()->create(['nombre' => 'Sala 2']);

        $this->delete("/areas/{$area->id}")->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseCount('areas', 0);
        $this->assertDatabaseCount('sectores', 0);
    }

    public function test_un_sector_sin_equipos_se_elimina(): void
    {
        $area = Area::create(['nombre' => 'Guardia']);
        $sobra = $area->sectores()->create(['nombre' => 'Enfermería']);
        $area->sectores()->create(['nombre' => 'Triage']);

        $this->delete("/sectores/{$sobra->id}")->assertSessionHasNoErrors();

        $this->assertSame(['Triage'], $area->sectores()->pluck('nombre')->all());
        $this->assertDatabaseCount('areas', 1);
    }

    /** Un área con un sector y dos equipos (uno de baja). */
    private function conEquipos(string $area = 'Guardiaa', string $sector = 'Triaje'): Sector
    {
        $a = Area::create(['nombre' => $area]);
        $s = $a->sectores()->create(['nombre' => $sector]);
        $this->equipo(['area_id' => $a->id, 'sector_id' => $s->id]);
        $this->equipo([
            'area_id' => $a->id, 'sector_id' => $s->id, 'numero_inventario' => 'INF-2', 'ip' => '10.0.0.9', 'estado' => Equipo::BAJA,
        ]);

        return $s;
    }

    public function test_con_equipos_hay_que_elegir_a_donde_pasan(): void
    {
        $sector = $this->conEquipos();

        $this->delete("/areas/{$sector->area_id}")->assertSessionHasErrors([
            'destino_area' => 'Elegí a qué área pasan sus equipos.',
            'destino_sector' => 'Elegí a qué sector pasan sus equipos.',
        ]);
        $this->delete("/sectores/{$sector->id}", ['destino_area' => 'Guardiaa'])->assertSessionHasErrors([
            'destino_sector' => 'Elegí a qué sector pasan sus equipos.',
        ]);

        $this->assertDatabaseCount('areas', 1);
        $this->assertDatabaseCount('sectores', 1);
    }

    public function test_eliminar_un_area_pasa_todos_sus_equipos_al_destino_incluidos_los_de_baja(): void
    {
        $sector = $this->conEquipos();
        $guardia = Area::create(['nombre' => 'Guardia']);
        $triage = $guardia->sectores()->create(['nombre' => 'Triage']);

        $this->delete("/areas/{$sector->area_id}", ['destino_area' => 'guardia', 'destino_sector' => 'TRIAGE'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Guardia'], Area::pluck('nombre')->all());
        $this->assertSame(2, Equipo::where('area_id', $guardia->id)->where('sector_id', $triage->id)->count());
        $this->assertSame(1, Equipo::where('sector_id', $triage->id)->where('estado', Equipo::BAJA)->count());
    }

    public function test_eliminar_un_sector_pasa_sus_equipos_a_otro_sector_de_la_misma_area(): void
    {
        $sector = $this->conEquipos('Guardia', 'Triaje');
        $triage = $sector->area->sectores()->create(['nombre' => 'Triage']);

        $this->delete("/sectores/{$sector->id}", ['destino_area' => 'Guardia', 'destino_sector' => 'Triage'])
            ->assertSessionHasNoErrors();

        $this->assertFalse(Sector::whereKey($sector->id)->exists());
        $this->assertSame(2, Equipo::where('sector_id', $triage->id)->count());
    }

    public function test_el_destino_no_puede_ser_lo_que_se_elimina(): void
    {
        $sector = $this->conEquipos('Guardia', 'Triage');

        $this->delete("/areas/{$sector->area_id}", ['destino_area' => 'GUARDIA', 'destino_sector' => 'Box 1'])
            ->assertSessionHasErrors(['destino_area' => 'Elegí otra área: «Guardia» se va a eliminar.']);
        $this->delete("/sectores/{$sector->id}", ['destino_area' => 'Guardia', 'destino_sector' => 'triage'])
            ->assertSessionHasErrors(['destino_sector' => 'Elegí otro sector: «Triage» se va a eliminar.']);

        $this->assertDatabaseCount('sectores', 1);
        $this->assertSame(2, Equipo::where('sector_id', $sector->id)->count());
    }

    public function test_el_destino_se_crea_si_no_existe(): void
    {
        $sector = $this->conEquipos();

        $this->delete("/areas/{$sector->area_id}", ['destino_area' => 'Pediatría', 'destino_sector' => 'Sala 1'])
            ->assertSessionHasNoErrors();

        $nuevo = Sector::where('nombre', 'Sala 1')->firstOrFail();
        $this->assertSame('Pediatría', $nuevo->area->nombre);
        $this->assertSame(2, $nuevo->equipos()->count());
        $this->assertSame(['Pediatría'], Area::pluck('nombre')->all());
    }

    public function test_un_sector_puede_pasar_sus_equipos_a_otra_area(): void
    {
        $sector = $this->conEquipos('Guardia', 'Triage');
        $sector->area->sectores()->create(['nombre' => 'Box 1']);

        $this->delete("/sectores/{$sector->id}", ['destino_area' => 'Laboratorio', 'destino_sector' => 'Química'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Equipo::whereHas('area', fn ($q) => $q->where('nombre', 'Laboratorio'))->count());
        $this->assertSame(['Box 1'], Area::where('nombre', 'Guardia')->first()->sectores()->pluck('nombre')->all());
    }

    public function test_el_formulario_sabe_cuantos_equipos_tiene_cada_area_y_sector(): void
    {
        $area = Area::create(['nombre' => 'Guardia']);
        $triage = $area->sectores()->create(['nombre' => 'Triage']);
        $area->sectores()->create(['nombre' => 'Box 1']);
        $this->equipo(['area_id' => $area->id, 'sector_id' => $triage->id, 'estado' => Equipo::BAJA]);

        $this->get('/pc/nuevo')->assertInertia(fn ($p) => $p
            ->where('ubicaciones.0.id', $area->id)
            ->where('ubicaciones.0.equipos', 1)
            ->where('ubicaciones.0.sectores.0.nombre', 'Box 1')
            ->where('ubicaciones.0.sectores.0.equipos', 0)
            ->where('ubicaciones.0.sectores.1.id', $triage->id)
            ->where('ubicaciones.0.sectores.1.equipos', 1)
            ->etc());
    }

    public function test_hace_falta_iniciar_sesion(): void
    {
        $area = Area::create(['nombre' => 'Guardia']);
        auth()->logout();

        $this->delete("/areas/{$area->id}")->assertRedirect('/ingresar');
        $this->assertDatabaseCount('areas', 1);
    }

    public function test_el_destino_no_puede_estar_en_blanco_ni_ser_demasiado_largo(): void
    {
        $this->administrador();
        $sector = $this->conEquipos();

        foreach (['   ', str_repeat('a', 121)] as $valor) {
            $this->delete("/areas/{$sector->area_id}", ['destino_area' => $valor, 'destino_sector' => $valor])
                ->assertSessionHasErrors(['destino_area', 'destino_sector']);
        }

        $this->assertModelExists($sector);
    }
}
