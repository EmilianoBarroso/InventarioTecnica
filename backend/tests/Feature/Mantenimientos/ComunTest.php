<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Services\Mantenimientos\ImpresoraMantenimientoService;
use App\Services\Mantenimientos\MantenimientoBase;
use App\Services\Mantenimientos\PcMantenimientoService;
use App\Services\Mantenimientos\RouterMantenimientoService;
use App\Services\Mantenimientos\TelefonoMantenimientoService;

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
