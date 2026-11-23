<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MantenimientosTest extends TestCase
{
    use RefreshDatabase;

    private Equipo $pc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->pc = Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'ip' => '10.0.0.1', 'version_windows' => 'W11',
            'estado' => Equipo::ALTA, 'area_id' => Area::create(['nombre' => 'Guardia'])->id,
        ]);
        $this->pc->componentes()->create(['tipo' => 'Disco', 'nombre' => 'WD Blue', 'marca' => 'WD', 'modelo' => '500', 'orden' => 0]);
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'equipo_id' => $this->pc->id, 'tipo_equipo' => 'pc', 'fecha' => now()->toDateString(), 'tipo' => 'correctivo',
            'descripcion' => 'Se cambió el disco', 'tecnico' => 'Jorge Pereyra',
        ];
    }

    public function test_registra_un_mantenimiento(): void
    {
        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mantenimientos', ['equipo_id' => $this->pc->id, 'tecnico' => 'Jorge Pereyra']);
    }

    public function test_valida_con_los_mensajes_del_front(): void
    {
        $this->post('/mantenimientos', ['tipo_equipo' => 'pc'])->assertSessionHasErrors([
            'equipo_id' => 'Elegí la PC.', 'fecha' => 'Indicá la fecha del mantenimiento.', 'tipo' => 'Elegí el tipo de mantenimiento.',
            'descripcion' => 'Contá qué se hizo.', 'tecnico' => 'Indicá quién lo hizo.',
        ]);
        $this->post('/mantenimientos', $this->datos(['fecha' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser posterior a hoy.']);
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

    public function test_una_pc_en_reparacion_si_admite_mantenimientos(): void
    {
        $this->pc->update(['estado' => Equipo::REPARACION]);

        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();
    }

    private function impresora(): Equipo
    {
        return Equipo::create([
            'tipo' => Equipo::IMPRESORA, 'nombre' => 'Impresora', 'numero_inventario' => 'IMP-1', 'ip' => '10.0.0.9',
            'estado' => Equipo::ALTA, 'area_id' => $this->pc->area_id,
        ]);
    }

    public function test_la_impresora_pide_proveedor_y_problema(): void
    {
        $impresora = $this->impresora();

        $this->post('/mantenimientos', [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'fecha' => now()->toDateString(), 'tipo' => 'correctivo',
            'descripcion' => '', 'tecnico' => 'Jorge Pereyra', 'proveedor' => '',
        ])->assertSessionHasErrors([
            'descripcion' => 'Contá qué problema tiene la impresora.', 'proveedor' => 'Indicá a qué proveedor se envió.',
        ]);
    }

    public function test_registrar_el_envio_de_una_impresora_la_deja_en_reparacion(): void
    {
        $impresora = $this->impresora();
        $fecha = now()->subDays(2)->toDateString();

        $this->post('/mantenimientos', [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'fecha' => $fecha, 'tipo' => 'correctivo',
            'descripcion' => 'Se atasca el papel', 'tecnico' => 'Jorge Pereyra', 'proveedor' => 'Servicio Técnico Cuyo',
        ])->assertSessionHasNoErrors();

        $impresora->refresh();
        $this->assertSame(Equipo::REPARACION, $impresora->estado);
        $this->assertSame($fecha, $impresora->fecha_reparacion->toDateString());
        $this->assertSame('Se atasca el papel', $impresora->motivo_reparacion);

        $this->delete("/equipos/{$impresora->id}/reparacion")->assertSessionHasNoErrors();
        $this->assertSame(Equipo::ALTA, $impresora->fresh()->estado);
    }

    public function test_un_mantenimiento_de_pc_no_la_manda_a_reparacion(): void
    {
        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();

        $this->assertSame(Equipo::ALTA, $this->pc->fresh()->estado);
    }

    public function test_lo_reemplazado_actualiza_la_ficha_y_guarda_lo_que_habia_antes(): void
    {
        $this->post('/mantenimientos', $this->datos(['componentes' => [
            ['componente' => 'disco', 'accion' => 'reemplazado', 'detalle' => 'Kingston A400 480 GB'],
            ['componente' => 'Fuente', 'accion' => 'reparado'],
        ]]))->assertSessionHasNoErrors();

        $m = Mantenimiento::with('componentes')->first();
        $this->assertSame('WD Blue WD 500', $m->componentes[0]->anterior);
        $this->assertSame('', $m->componentes[1]->detalle);

        $disco = $this->pc->componentes()->where('tipo', 'Disco')->first();
        $this->assertSame('Kingston A400 480 GB', $disco->nombre);
        $this->assertSame('', $disco->marca);
        $this->assertCount(1, $this->pc->componentes()->get(), 'un componente reparado no se agrega a la PC');
    }

    public function test_un_componente_nuevo_reemplazado_se_agrega_a_la_pc(): void
    {
        $this->post('/mantenimientos', $this->datos(['componentes' => [
            ['componente' => 'Fuente', 'accion' => 'reemplazado', 'detalle' => 'Fuente 500 W'],
        ]]));

        $this->assertTrue($this->pc->componentes()->where('tipo', 'Fuente')->where('nombre', 'Fuente 500 W')->exists());
    }

    public function test_pide_por_cual_se_reemplazo(): void
    {
        $this->post('/mantenimientos', $this->datos(['componentes' => [['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => '']]]))
            ->assertSessionHasErrors(['componentes.0.detalle' => 'Indicá por cuál se reemplazó.']);
    }

    public function test_editar_no_toca_la_pc_y_conserva_lo_que_habia_antes(): void
    {
        $this->post('/mantenimientos', $this->datos(['componentes' => [['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => 'Kingston']]]));
        $m = Mantenimiento::first();

        $this->put("/mantenimientos/{$m->id}", $this->datos(['descripcion' => 'Corregido', 'componentes' => [
            ['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => 'Crucial MX500'],
        ]]))->assertSessionHasNoErrors();

        $m->refresh()->load('componentes');
        $this->assertSame('Corregido', $m->descripcion);
        $this->assertSame('WD Blue WD 500', $m->componentes[0]->anterior);
        $this->assertSame('Kingston', $this->pc->componentes()->where('tipo', 'Disco')->first()->nombre, 'la PC no cambia al editar');
    }

    public function test_eliminar_un_mantenimiento(): void
    {
        $this->post('/mantenimientos', $this->datos());

        $this->delete('/mantenimientos/'.Mantenimiento::first()->id)->assertSessionHasNoErrors();

        $this->assertDatabaseCount('mantenimientos', 0);
    }

    public function test_el_historial_trae_sugerencias_de_tecnicos_y_repuestos(): void
    {
        $this->post('/mantenimientos', $this->datos(['componentes' => [['componente' => 'Disco', 'accion' => 'reemplazado', 'detalle' => 'Kingston']]]));

        $this->get('/pc/mantenimientos')->assertInertia(fn ($p) => $p
            ->component('equipos/Mantenimientos')
            ->has('mantenimientos', 1)
            ->where('sugerencias.tecnicos.0', 'Jorge Pereyra')
            ->where('sugerencias.reemplazos.0.componente', 'Disco')
            ->where('sugerencias.reemplazos.0.textos.0', 'Kingston')
            ->etc());
    }
}
