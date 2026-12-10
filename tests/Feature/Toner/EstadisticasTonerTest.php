<?php

namespace Tests\Feature\Toner;

use Carbon\Carbon;

/** HU-31 (RF-12): estadísticas por período y planificación de compras. */
class EstadisticasTonerTest extends TonerTestCase
{
    private function dia(int $atras): string
    {
        return Carbon::today()->subDays($atras)->toDateString();
    }

    /** (Los modelos salen por marca y modelo: CE505A primero.) HP CF258A: stock inicial 2, mínimo 2, compra de 5 a $100 y tres instalaciones (3.000 y 1.000 páginas). HP CE505A sin movimientos. */
    private function escenario(): array
    {
        $a = $this->toner(['modelo' => 'CF258A', 'cantidad' => 2, 'minimo' => 2]);
        $b = $this->toner(['modelo' => 'CE505A', 'cantidad' => 1, 'minimo' => 0]);
        $impresora = $this->impresora(['toner_id' => $a->id]);
        $this->post("/toner/{$a->id}/compras", ['fecha' => $this->dia(50), 'cantidad' => '5', 'precio_unitario' => '100'])->assertSessionHasNoErrors();
        foreach ([[40, 1000], [20, 4000], [10, 5000]] as [$atras, $contador]) {
            $this->post('/toner/instalaciones', ['equipo_id' => $impresora->id, 'toner_id' => $a->id, 'fecha' => $this->dia($atras), 'contador' => (string) $contador])
                ->assertSessionHasNoErrors();
        }

        return [$a, $b];
    }

    private function estadisticas(array $consulta = ['desde' => null, 'hasta' => null])
    {
        $consulta = array_filter($consulta) ?: ['desde' => $this->dia(60), 'hasta' => $this->dia(0)];

        return $this->get('/toner/estadisticas?'.http_build_query($consulta));
    }

    public function test_cada_cifra_del_periodo(): void
    {
        [$a] = $this->escenario();

        $this->estadisticas(['desde' => $this->dia(60), 'hasta' => $this->dia(0)])->assertInertia(fn ($p) => $p
            ->component('toner/Estadisticas')
            ->where('estadisticas.desde', $this->dia(60))
            ->where('estadisticas.totales.consumidos', 3)
            ->where('estadisticas.totales.paginas', 4000)
            ->where('estadisticas.totales.rendimiento', 2000)
            ->where('estadisticas.totales.gasto', 500)
            ->where('estadisticas.totales.para_reponer', 1)
            ->where('estadisticas.modelos.1.id', $a->id)
            ->where('estadisticas.modelos.1.consumidos', 3)
            ->where('estadisticas.modelos.1.reemplazados', 2)
            ->where('estadisticas.modelos.1.rendimiento', 2000)
            ->where('estadisticas.modelos.1.precio', 100)
            ->where('estadisticas.modelos.1.costo_por_pagina', 0.05)
            ->where('estadisticas.modelos.1.stock', 4)
            // ⌈3 ÷ (61 ÷ 30,4) × 6⌉ + mínimo 2 − stock 4 = 9 + 2 − 4
            ->where('estadisticas.modelos.1.sugerida', 7)
            ->where('estadisticas.reposicion.0.id', $a->id)
            ->has('estadisticas.reposicion', 1)
            ->has('estadisticas.por_mes')
            ->has('toners', 2));
    }

    public function test_un_modelo_sin_reemplazos_da_sin_datos_y_no_pide_reposicion(): void
    {
        [, $b] = $this->escenario();

        $this->estadisticas()->assertInertia(fn ($p) => $p
            ->where('estadisticas.modelos.0.id', $b->id)
            ->where('estadisticas.modelos.0.consumidos', 0)
            ->where('estadisticas.modelos.0.rendimiento', null)
            ->where('estadisticas.modelos.0.costo_por_pagina', null)
            ->where('estadisticas.modelos.0.sugerida', 0)
            ->where('estadisticas.modelos.0.requiere_reposicion', false));
    }

    public function test_solo_cuenta_lo_que_cae_en_el_periodo(): void
    {
        $this->escenario();

        // Entre hace 30 y hace 15 días: una instalación (la de hace 20) y un reemplazo (el de hace 20, con 3.000 páginas).
        $this->get('/toner/estadisticas?'.http_build_query(['desde' => $this->dia(30), 'hasta' => $this->dia(15)]))
            ->assertInertia(fn ($p) => $p
                ->where('estadisticas.totales.consumidos', 1)
                ->where('estadisticas.totales.paginas', 3000)
                ->where('estadisticas.totales.rendimiento', 3000)
                ->where('estadisticas.totales.gasto', 0)
                ->where('estadisticas.modelos.1.costo_por_pagina', 0.03));
    }

    public function test_por_defecto_son_los_ultimos_6_meses(): void
    {
        $this->escenario();

        $this->get('/toner/estadisticas')->assertInertia(fn ($p) => $p
            ->where('estadisticas.desde', Carbon::today()->subMonthsNoOverflow(6)->addDay()->toDateString())
            ->where('estadisticas.hasta', Carbon::today()->toDateString())
            ->where('estadisticas.totales.consumidos', 3));
    }

    public function test_el_rango_invalido_da_error(): void
    {
        $this->get('/toner/estadisticas?desde='.$this->dia(0).'&hasta='.$this->dia(5))
            ->assertSessionHasErrors(['desde' => 'La fecha Desde no puede ser posterior a Hasta.']);
        $this->get('/toner/estadisticas?desde=2026-13-45')->assertSessionHasErrors('desde');
    }

    public function test_el_tablero_manda_las_estadisticas_de_los_ultimos_6_meses(): void
    {
        $this->escenario();

        $this->get('/')->assertInertia(fn ($p) => $p
            ->component('Tablero')
            ->where('estadisticasToner.desde', Carbon::today()->subMonthsNoOverflow(6)->addDay()->toDateString())
            ->where('estadisticasToner.totales.consumidos', 3)
            ->has('estadisticasToner.reposicion'));
    }
}
