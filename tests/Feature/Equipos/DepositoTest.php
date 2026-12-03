<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use Inertia\Testing\AssertableInertia as Pagina;

/** El Depósito: los equipos de baja salen de la lista de su tipo y se ven todos juntos en `/deposito`. */
class DepositoTest extends EquipoTestCase
{
    private function enDeposito(array $datos = []): Equipo
    {
        return $this->equipo($datos + [
            'estado' => Equipo::BAJA, 'fecha_baja' => '2026-11-10', 'motivo_baja' => 'Obsolescencia',
        ]);
    }

    public function test_el_deposito_trae_los_de_baja_de_los_cuatro_tipos_con_la_baja_mas_reciente_primero(): void
    {
        $sector = Area::firstOrCreate(['nombre' => 'Guardia'])->sectores()->create(['nombre' => 'Triage']);
        $this->equipo(['numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1']);
        $this->equipo(['numero_inventario' => 'INF-0002', 'ip' => '10.0.0.2', 'estado' => Equipo::REPARACION]);

        foreach (Equipo::TIPOS as $i => $tipo) {
            $this->enDeposito([
                'tipo' => $tipo, 'nombre' => "Equipo $tipo", 'numero_inventario' => "DEP-$i", 'ip' => null,
                'sector_id' => $sector->id, 'fecha_baja' => '2026-11-1'.$i,
            ]);
        }

        $this->get('/deposito')->assertOk()->assertInertia(fn (Pagina $pagina) => $pagina
            ->component('Deposito')
            ->has('equipos', 4)
            ->where('equipos.0.tipo', Equipo::ROUTER)
            ->where('equipos.3.tipo', Equipo::PC)
            ->where('equipos.0.area', 'Guardia')
            ->where('equipos.0.sector', 'Triage')
            ->where('equipos.0.motivo_baja', 'Obsolescencia')
            ->where('equipos.0.fecha_baja', '2026-11-13')
        );
    }

    public function test_la_lista_de_cada_tipo_no_trae_los_de_baja_y_dice_cuantos_hay_en_el_deposito(): void
    {
        $this->equipo(['numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1']);
        $this->equipo(['numero_inventario' => 'INF-0002', 'ip' => '10.0.0.2', 'estado' => Equipo::REPARACION]);
        $this->enDeposito(['numero_inventario' => 'INF-0003', 'ip' => null]);
        $this->enDeposito(['tipo' => Equipo::ROUTER, 'numero_inventario' => 'RED-0001', 'ip' => null]);

        $this->get('/pc')->assertInertia(fn (Pagina $pagina) => $pagina
            ->has('equipos', 2)
            ->where('enDeposito', 1)
            // La ventana de mantenimiento sigue sugiriendo lo cargado en todas las PC.
            ->has('pcs', 3)
        );
        $this->get('/routers')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 0)->where('enDeposito', 1));
        $this->get('/impresoras')->assertInertia(fn (Pagina $pagina) => $pagina->where('enDeposito', 0));
    }

    public function test_el_alta_sigue_viendo_los_de_baja_porque_su_numero_de_inventario_no_se_libera(): void
    {
        $this->enDeposito(['numero_inventario' => 'INF-0002', 'ip' => null]);

        $this->get('/pc/nuevo')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 1));
        $this->post('/equipos/verificar', $this->datosPc())->assertSessionHasErrors('numero_inventario');
    }

    public function test_al_dar_de_alta_desde_el_deposito_vuelve_a_la_lista_de_su_tipo(): void
    {
        $equipo = $this->enDeposito(['ip' => null]);

        $this->from('/deposito')->post("/equipos/{$equipo->id}/alta")->assertRedirect('/deposito')->assertSessionHasNoErrors();

        $this->get('/deposito')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 0));
        $this->get('/pc')->assertInertia(fn (Pagina $pagina) => $pagina->has('equipos', 1)->where('enDeposito', 0));
    }
}
