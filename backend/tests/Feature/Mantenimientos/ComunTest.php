<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\User;
use App\Services\Mantenimientos\ImpresoraMantenimientoService;
use App\Services\Mantenimientos\MantenimientoBase;
use App\Services\Mantenimientos\PcMantenimientoService;
use App\Services\Mantenimientos\RouterMantenimientoService;
use App\Services\Mantenimientos\TelefonoMantenimientoService;
use Illuminate\Support\Carbon;

/** Reglas comunes del mantenimiento de los cuatro equipos (`MantenimientoBase`). */
class ComunTest extends MantenimientoTestCase
{
    public function test_cada_tipo_tiene_su_service_de_mantenimiento(): void
    {
        $this->assertInstanceOf(PcMantenimientoService::class, MantenimientoBase::para(Equipo::PC));
        $this->assertInstanceOf(ImpresoraMantenimientoService::class, MantenimientoBase::para(Equipo::IMPRESORA));
        $this->assertInstanceOf(TelefonoMantenimientoService::class, MantenimientoBase::para(Equipo::TELEFONO));
        $this->assertInstanceOf(RouterMantenimientoService::class, MantenimientoBase::para(Equipo::ROUTER));
    }

    public function test_registra_mantenimientos_de_telefonos_y_routers(): void
    {
        $telefono = Equipo::create([
            'tipo' => Equipo::TELEFONO, 'nombre' => 'Interno 2201', 'numero_inventario' => 'TEL-1', 'interno' => '2201',
            'tipo_telefono' => 'analogico', 'estado' => Equipo::ALTA, 'area_id' => $this->pc->area_id,
        ]);
        $router = Equipo::create([
            'tipo' => Equipo::ROUTER, 'nombre' => 'Router', 'numero_inventario' => 'RTR-1', 'ip' => '10.0.0.254',
            'marca' => 'MikroTik', 'modelo' => 'RB4011', 'estado' => Equipo::ALTA, 'area_id' => $this->pc->area_id,
        ]);

        $this->post('/mantenimientos', $this->datos(['equipo_id' => $telefono->id, 'tipo_equipo' => 'telefono']))->assertSessionHasNoErrors();
        $this->post('/mantenimientos', $this->datos(['equipo_id' => $router->id, 'tipo_equipo' => 'router']))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('mantenimientos', 2);
        $this->assertSame(Equipo::ALTA, $router->fresh()->estado, 'solo las impresoras quedan en reparación');
    }

    public function test_sin_tipo_ni_equipo_pide_elegir_el_equipo(): void
    {
        $this->post('/mantenimientos', ['fecha' => now()->toDateString()])->assertSessionHasErrors(['equipo_id' => 'Elegí el equipo.']);
    }

    public function test_registra_un_mantenimiento(): void
    {
        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mantenimientos', ['equipo_id' => $this->pc->id, 'tecnico_id' => $this->tecnico->id, 'tecnico' => 'Jorge Pereyra']);
    }

    public function test_el_tecnico_es_un_usuario_y_se_guarda_con_su_nombre(): void
    {
        $this->post('/mantenimientos', $this->datos(['tecnico' => 'Un nombre inventado']))->assertSessionHasNoErrors();

        $mantenimiento = Mantenimiento::first();
        $this->assertSame($this->tecnico->id, $mantenimiento->tecnico_id);
        $this->assertSame('Jorge Pereyra', $mantenimiento->tecnico, 'el nombre sale del usuario, no de lo que llegue escrito');
        $this->assertTrue($mantenimiento->responsable->is($this->tecnico));
    }

    public function test_el_tecnico_tiene_que_ser_un_usuario_existente(): void
    {
        $this->post('/mantenimientos', $this->datos(['tecnico_id' => '']))->assertSessionHasErrors(['tecnico_id' => 'Elegí el técnico.']);
        $this->post('/mantenimientos', $this->datos(['tecnico_id' => 9999]))->assertSessionHasErrors(['tecnico_id' => 'Elegí el técnico.']);
        $this->post('/mantenimientos', $this->datos(['tecnico_id' => null, 'tecnico' => 'Jorge Pereyra']))
            ->assertSessionHasErrors(['tecnico_id' => 'Elegí el técnico.']);
        $this->assertDatabaseCount('mantenimientos', 0);
    }

    public function test_cualquier_usuario_puede_ser_tecnico_y_no_hace_falta_ser_quien_tiene_la_sesion(): void
    {
        $this->actingAs(User::factory()->administrador()->create());

        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();

        $this->assertSame('Jorge Pereyra', Mantenimiento::first()->tecnico);
    }

    public function test_al_editar_se_puede_cambiar_el_tecnico(): void
    {
        $otro = User::factory()->create(['name' => 'Ignacio Bustos']);
        $this->post('/mantenimientos', $this->datos());

        $this->put('/mantenimientos/'.Mantenimiento::first()->id, $this->datos(['tecnico_id' => $otro->id]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mantenimientos', ['tecnico_id' => $otro->id, 'tecnico' => 'Ignacio Bustos']);
    }

    public function test_eliminar_al_tecnico_conserva_su_nombre_en_el_mantenimiento(): void
    {
        $this->post('/mantenimientos', $this->datos());

        $this->tecnico->delete();

        $mantenimiento = Mantenimiento::first();
        $this->assertNull($mantenimiento->tecnico_id);
        $this->assertSame('Jorge Pereyra', $mantenimiento->tecnico);
    }

    public function test_valida_con_los_mensajes_del_front(): void
    {
        $this->post('/mantenimientos', ['tipo_equipo' => 'pc'])->assertSessionHasErrors([
            'equipo_id' => 'Elegí la PC.', 'tipo' => 'Elegí el tipo de mantenimiento.',
            'descripcion' => 'Contá qué se hizo.', 'tecnico_id' => 'Elegí el técnico.',
        ])->assertSessionDoesntHaveErrors('fecha'); // la fecha no se pide: la pone el sistema
    }

    public function test_la_fecha_la_pone_el_sistema_y_no_la_que_llegue(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 09:30'));

        $this->post('/mantenimientos', $this->datos(['fecha' => '2020-01-15']))->assertSessionHasNoErrors();
        $this->post('/mantenimientos', $this->datos(['fecha' => now()->addDays(3)->toDateString()]))->assertSessionHasNoErrors();

        $this->assertSame(['2026-12-02', '2026-12-02'], Mantenimiento::orderBy('id')->get()->map(fn ($m) => $m->fecha->toDateString())->all());
        $this->assertSame('2026-12-02 09:30', Mantenimiento::first()->created_at->format('Y-m-d H:i'));
    }

    public function test_al_editar_se_conserva_la_fecha_aunque_llegue_otra(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 10:00'));
        $this->post('/mantenimientos', $this->datos());
        $this->travelTo(Carbon::parse('2026-12-02 15:00'));
        $mantenimiento = Mantenimiento::first();

        $this->put("/mantenimientos/{$mantenimiento->id}", $this->datos(['descripcion' => 'Corregido', 'fecha' => '2026-12-01']))->assertSessionHasNoErrors();

        $mantenimiento->refresh();
        $this->assertSame('Corregido', $mantenimiento->descripcion);
        $this->assertSame('2026-11-27', $mantenimiento->fecha->toDateString());
        $this->assertSame('2026-11-27 10:00', $mantenimiento->created_at->format('Y-m-d H:i'));
    }

    public function test_el_historial_trae_cuando_se_registro_cada_mantenimiento(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:32'));
        $this->post('/mantenimientos', $this->datos());
        $this->travelBack();

        $this->get('/pc/mantenimientos')->assertInertia(fn ($p) => $p
            ->where('mantenimientos.0.fecha', '2026-11-30')
            ->where('mantenimientos.0.registrado', '2026-11-30 10:32')
            ->etc());
    }

    public function test_no_mezcla_tipos_de_equipo(): void
    {
        $this->post('/mantenimientos', $this->datos(['tipo_equipo' => 'impresora']))
            ->assertSessionHasErrors(['equipo_id' => 'Elegí la impresora.']);
    }

    public function test_no_se_registran_mantenimientos_a_un_equipo_de_baja(): void
    {
        $this->pc->update(['estado' => Equipo::BAJA]);

        $this->post('/mantenimientos', $this->datos())
            ->assertSessionHasErrors(['equipo_id' => 'Ese equipo está de baja: volvelo a dar de alta para registrarle mantenimientos.']);
    }

    public function test_eliminar_un_mantenimiento(): void
    {
        $this->post('/mantenimientos', $this->datos());

        $this->delete('/mantenimientos/'.Mantenimiento::first()->id)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('mantenimientos', 0);
    }

    public function test_el_historial_trae_los_tecnicos_y_las_sugerencias_de_repuestos(): void
    {
        $this->post('/mantenimientos', $this->datos(['componentes' => [['componente' => 'Disco', 'accion' => 'reemplazado', 'nombre' => 'SSD', 'modelo' => '480 GB', 'marca' => 'Kingston']]]));

        $this->get('/pc/mantenimientos')->assertInertia(fn ($p) => $p
            ->component('equipos/Mantenimientos')
            ->has('mantenimientos', 1)
            ->where('mantenimientos.0.tecnico_id', $this->tecnico->id)
            ->has('sugerencias.tecnicos', 2) // los usuarios, ordenados por nombre: Jorge Pereyra y el de la sesión
            ->where('sugerencias.tecnicos.0', ['id' => $this->tecnico->id, 'nombre' => 'Jorge Pereyra'])
            ->where('sugerencias.reemplazos.0.componente', 'Disco')
            ->where('sugerencias.reemplazos.0.textos.0', 'SSD 480 GB Kingston')
            ->etc());
    }
}
