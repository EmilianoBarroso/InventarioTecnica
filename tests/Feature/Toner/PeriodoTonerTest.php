<?php

namespace Tests\Feature\Toner;

class PeriodoTonerTest extends TonerTestCase
{
    public function test_el_periodo_por_defecto_no_se_corre_a_fin_de_mes(): void
    {
        $this->get('/toner/estadisticas?hasta=2026-08-31')->assertInertia(fn ($p) => $p
            ->where('estadisticas.desde', '2026-03-01')
            ->etc());
    }
}