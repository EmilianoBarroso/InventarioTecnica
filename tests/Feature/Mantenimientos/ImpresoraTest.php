<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\User;
use App\Services\Equipos\UbicacionService;

/** Impresoras: envíos al proveedor y regreso (`ImpresoraMantenimientoService` y `ImpresoraService::marcarReparada`). */
class ImpresoraTest extends MantenimientoTestCase
{
    public function test_la_impresora_pide_proveedor_y_problema(): void
    {
        $impresora = $this->impresora();

        $this->post('/mantenimientos', [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'tipo' => 'correctivo',
            'descripcion' => '', 'tecnico_id' => $this->tecnico->id, 'proveedor' => '',
        ])->assertSessionHasErrors([
            'descripcion' => 'Contá qué problema tiene la impresora.', 'proveedor' => 'Indicá a qué proveedor se envió.',
        ]);
    }

    public function test_registrar_el_envio_de_una_impresora_la_deja_en_reparacion(): void
    {
        $impresora = $this->impresora();
        $fecha = now()->subDays(2)->toDateString();

        $this->enviarImpresora($impresora, $fecha);

        $impresora->refresh();
        $this->assertSame(Equipo::REPARACION, $impresora->estado);
        $this->assertSame($fecha, $impresora->fecha_reparacion->toDateString());
        $this->assertSame('Se atasca el papel', $impresora->motivo_reparacion);

        $this->delete("/equipos/{$impresora->id}/reparacion")->assertSessionHasNoErrors();
        $this->assertSame(Equipo::ALTA, $impresora->fresh()->estado);
    }

    public function test_el_envio_de_una_impresora_se_guarda_siempre_como_correctivo(): void
    {
        $this->enviarImpresora($this->impresora(), now()->toDateString());

        $this->assertSame('correctivo', Mantenimiento::first()->tipo);
    }

    public function test_marcar_reparada_guarda_cuando_volvio_y_que_le_hizo_el_proveedor(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(5)->toDateString());
        $regreso = now()->subDay()->toDateString();

        $this->delete("/equipos/{$impresora->id}/reparacion", ['fecha' => $regreso, 'resultado' => 'Cambio de rodillos'])
            ->assertSessionHasNoErrors();

        $envio = Mantenimiento::first();
        $this->assertSame($regreso, $envio->fecha_regreso->toDateString());
        $this->assertSame('Cambio de rodillos', $envio->resultado);
        $this->assertSame(Equipo::ALTA, $impresora->fresh()->estado);
    }

    public function test_la_fecha_de_regreso_no_puede_ser_anterior_al_envio_ni_futura(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(3)->toDateString());

        $this->delete("/equipos/{$impresora->id}/reparacion", ['fecha' => now()->subDays(4)->toDateString()])
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser anterior al envío.']);
        $this->delete("/equipos/{$impresora->id}/reparacion", ['fecha' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser posterior a hoy.']);
        $this->assertSame(Equipo::REPARACION, $impresora->fresh()->estado);
        $this->assertNull(Mantenimiento::first()->fecha_regreso);
    }

    public function test_el_administrador_corrige_la_fecha_de_envio_pero_no_despues_del_regreso(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(5)->toDateString());
        $this->delete("/equipos/{$impresora->id}/reparacion", ['fecha' => now()->subDay()->toDateString(), 'resultado' => 'Cambio de rodillos']);
        $envio = Mantenimiento::first();
        $this->actingAs(User::factory()->administrador()->create());
        $datos = fn (string $fecha) => [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'descripcion' => 'Se atasca el papel',
            'tecnico_id' => $this->tecnico->id, 'proveedor' => 'Servicio Técnico Cuyo', 'fecha' => $fecha,
        ];

        $this->put("/mantenimientos/{$envio->id}", $datos(now()->toDateString()))
            ->assertSessionHasErrors(['fecha' => 'La fecha de envío no puede ser posterior al regreso.']);
        $this->assertSame(now()->subDays(5)->toDateString(), $envio->refresh()->fecha->toDateString());

        $this->put("/mantenimientos/{$envio->id}", $datos(now()->subDays(6)->toDateString()))->assertSessionHasNoErrors();
        $this->assertSame(now()->subDays(6)->toDateString(), $envio->refresh()->fecha->toDateString());
        $this->assertCount(1, $envio->cambiosFecha);
    }

    public function test_cambiar_la_fecha_del_envio_en_curso_actualiza_la_de_reparacion_de_la_impresora(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(2)->toDateString());
        $envio = Mantenimiento::first();
        $this->actingAs(User::factory()->administrador()->create());

        $this->put("/mantenimientos/{$envio->id}", [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'descripcion' => 'Se atasca el papel',
            'tecnico_id' => $this->tecnico->id, 'proveedor' => 'Servicio Técnico Cuyo', 'fecha' => now()->subDays(4)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame(now()->subDays(4)->toDateString(), $impresora->fresh()->fecha_reparacion->toDateString());
    }

    public function test_no_se_envia_dos_veces_una_impresora_que_esta_en_el_proveedor(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(2)->toDateString());

        $this->post('/mantenimientos', [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'tipo' => 'correctivo',
            'descripcion' => 'Otra vez', 'tecnico_id' => $this->tecnico->id, 'proveedor' => 'Servicio Técnico Cuyo',
        ])->assertSessionHasErrors(['equipo_id' => 'Esa impresora ya está en el proveedor: marcala como reparada cuando vuelva.']);
    }

    public function test_el_historial_marca_el_envio_en_curso(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(2)->toDateString());

        $this->get('/impresoras/mantenimientos')->assertInertia(fn ($p) => $p->where('mantenimientos.0.envio_en_curso', true)->etc());

        $this->delete("/equipos/{$impresora->id}/reparacion");

        $this->get('/impresoras/mantenimientos')->assertInertia(fn ($p) => $p->where('mantenimientos.0.envio_en_curso', false)->etc());
    }

    public function test_al_eliminar_el_envio_en_curso_la_impresora_deja_de_estar_en_reparacion(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->toDateString());
        $this->assertTrue($impresora->fresh()->estaEnReparacion());

        $this->administrador();
        $this->delete('/mantenimientos/'.Mantenimiento::first()->id)->assertSessionHasNoErrors();

        $this->assertSame(Equipo::ALTA, $impresora->fresh()->estado);
        $this->assertNull($impresora->fresh()->motivo_reparacion);
    }

    public function test_al_eliminar_un_envio_anterior_la_reparacion_actual_sigue(): void
    {
        $impresora = $this->impresora();
        // El primero queda sin regreso porque la impresora se dio de baja estando en el proveedor.
        $this->enviarImpresora($impresora, now()->subDays(5)->toDateString());
        $this->post("/equipos/{$impresora->id}/baja", ['ubicacion' => 'Estante 1'])->assertSessionHasNoErrors();
        app(UbicacionService::class)->sector(Area::firstWhere('nombre', 'Guardia'), 'Box 1');
        $this->post("/equipos/{$impresora->id}/alta", ['area' => 'Guardia', 'sector' => 'Box 1'])->assertSessionHasNoErrors();
        $this->enviarImpresora($impresora, now()->toDateString());

        $this->administrador();
        $this->delete('/mantenimientos/'.Mantenimiento::orderBy('id')->value('id'))->assertSessionHasNoErrors();

        $this->assertTrue($impresora->fresh()->estaEnReparacion());
    }

    public function test_no_se_marca_reparada_con_una_fecha_que_no_existe(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(2)->toDateString());

        $this->delete("/equipos/{$impresora->id}/reparacion", ['fecha' => '2026-02-30'])
            ->assertSessionHasErrors(['fecha' => 'Indicá la fecha en que volvió.']);

        $this->assertTrue($impresora->fresh()->estaEnReparacion());
    }
}
