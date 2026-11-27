<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;

/** Mantenimiento de PC: componentes cambiados y PC en reparación (`PcMantenimientoService`). */
class PcTest extends MantenimientoTestCase
{
    public function test_una_pc_en_reparacion_si_admite_mantenimientos(): void
    {
        $this->pc->update(['estado' => Equipo::REPARACION]);

        $this->post('/mantenimientos', $this->datos())->assertSessionHasNoErrors();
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
}
