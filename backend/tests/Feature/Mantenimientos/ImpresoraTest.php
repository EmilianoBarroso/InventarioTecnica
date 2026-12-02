<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;

/** Impresoras: envíos al proveedor y regreso (`ImpresoraMantenimientoService` y `ImpresoraService::marcarReparada`). */
class ImpresoraTest extends MantenimientoTestCase
{
    public function test_la_impresora_pide_proveedor_y_problema(): void
    {
        $impresora = $this->impresora();

        $this->post('/mantenimientos', [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'fecha' => now()->toDateString(), 'tipo' => 'correctivo',
            'descripcion' => '', 'tecnico_id' => $this->tecnico->id, 'proveedor' => '',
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
            'descripcion' => 'Se atasca el papel', 'tecnico_id' => $this->tecnico->id, 'proveedor' => 'Servicio Técnico Cuyo',
        ])->assertSessionHasNoErrors();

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

    public function test_no_se_envia_dos_veces_una_impresora_que_esta_en_el_proveedor(): void
    {
        $impresora = $this->impresora();
        $this->enviarImpresora($impresora, now()->subDays(2)->toDateString());

        $this->post('/mantenimientos', [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'fecha' => now()->toDateString(), 'tipo' => 'correctivo',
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
}
