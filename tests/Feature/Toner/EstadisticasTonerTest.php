<?php

namespace Tests\Feature\Toner;

use App\Models\Equipo;
use App\Models\Toner;
use App\Models\TonerUtilizacion;
use App\Models\User;
use Illuminate\Support\Carbon;

/** HU-31 (RF-12): consumo y rendimiento por modelo y por impresora. */
class EstadisticasTonerTest extends TonerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-11');
    }

    /** Una unidad cargada directamente; sin `fecha_reemplazo` sigue instalada. */
    private function unidad(Toner $toner, Equipo $impresora, array $datos): TonerUtilizacion
    {
        return TonerUtilizacion::create($datos + [
            'toner_id' => $toner->id, 'equipo_id' => $impresora->id,
            'impresora' => "{$impresora->numero_inventario} · {$impresora->nombre}", 'contador_inicial' => 0, 'usuario' => $this->usuario->name,
        ]);
    }

    private function reemplazada(Toner $toner, Equipo $impresora, string $desde, string $hasta, ?int $paginas): TonerUtilizacion
    {
        return $this->unidad($toner, $impresora, [
            'fecha_instalacion' => $desde, 'fecha_reemplazo' => $hasta,
            'contador_final' => $paginas, 'paginas' => $paginas,
        ]);
    }

    /**
     * (Los modelos salen por marca y modelo: CE505A primero.) CF258A: en la multifunción, dos reemplazadas (3.000
     * páginas en 61 días y 1.000 en 10), una sin contador final (20 días) y una instalada; en la láser, una de 2.000
     * páginas en 30 días. CE505A sin movimientos.
     */
    private function escenario(): array
    {
        $a = $this->toner();
        $b = $this->toner(['modelo' => 'CE505A']);
        $multi = $this->impresora();
        $laser = $this->impresora(['nombre' => 'Láser', 'numero_inventario' => 'IMP-0002']);

        // Instalada en mayo y reemplazada en julio: entra en julio con todas sus páginas.
        $this->reemplazada($a, $multi, '2026-05-02', '2026-07-02', 3000);
        $this->reemplazada($a, $multi, '2026-11-01', '2026-11-11', 1000);
        $this->reemplazada($a, $multi, '2026-11-11', '2026-12-01', null);
        $this->unidad($a, $multi, ['fecha_instalacion' => '2026-12-01']);
        $this->reemplazada($a, $laser, '2026-09-01', '2026-10-01', 2000);

        return [$a, $b, $multi, $laser];
    }

    public function test_las_cifras_totales_y_por_modelo(): void
    {
        [$a, $b] = $this->escenario();

        $this->get('/toner/estadisticas')->assertInertia(fn ($p) => $p
            ->component('toner/Estadisticas')
            ->where('estadisticas.totales.reemplazados', 4)
            ->where('estadisticas.totales.completos', 3)
            ->where('estadisticas.totales.paginas', 6000)
            ->where('estadisticas.totales.promedio', 2000)
            // (61 + 10 + 20 + 30) ÷ 4, contando la que no tiene contador final.
            ->where('estadisticas.totales.duracion', 30)
            ->where('estadisticas.modelos.1.id', $a->id)
            ->where('estadisticas.modelos.1.reemplazados', 4)
            ->where('estadisticas.modelos.1.completos', 3)
            ->where('estadisticas.modelos.1.paginas', 6000)
            ->where('estadisticas.modelos.1.promedio', 2000)
            ->where('estadisticas.modelos.0.id', $b->id)
            ->where('estadisticas.modelos.0.reemplazados', 0)
            ->where('estadisticas.modelos.0.promedio', null)
            ->where('estadisticas.modelos.0.duracion', null)
            // La reemplazada en julio entra entera en julio.
            ->where('estadisticas.serie.0.reemplazados', 1)
            ->where('estadisticas.serie.0.paginas', 3000)
            ->has('modelos', 2));
    }

    public function test_el_consumo_por_impresora_sobrevive_a_la_impresora_eliminada(): void
    {
        [, , , $laser] = $this->escenario();

        $this->get('/toner/estadisticas')->assertInertia(fn ($p) => $p
            ->has('estadisticas.impresoras', 2)
            ->where('estadisticas.impresoras.0.impresora', 'Multifunción')
            ->where('estadisticas.impresoras.0.area', 'Guardia')
            ->where('estadisticas.impresoras.0.reemplazados', 3)
            ->where('estadisticas.impresoras.0.completos', 2)
            ->where('estadisticas.impresoras.0.paginas', 4000)
            ->where('estadisticas.impresoras.1.impresora', 'Láser'));

        $laser->delete();

        $this->get('/toner/estadisticas')->assertInertia(fn ($p) => $p
            ->where('estadisticas.totales.reemplazados', 4)
            ->where('estadisticas.impresoras.1.impresora', 'IMP-0002 · Láser')
            ->where('estadisticas.impresoras.1.area', null)
            ->where('estadisticas.impresoras.1.paginas', 2000));
    }

    public function test_con_el_contador_reiniciado_se_usan_las_paginas_cargadas(): void
    {
        $toner = $this->toner(['cantidad' => 3]);
        $impresora = $this->impresora();
        foreach ([['2026-12-01', '5000', null], ['2026-12-10', '100', '800']] as [$fecha, $contador, $paginas]) {
            $this->post('/toner/instalaciones', ['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'fecha' => $fecha, 'contador' => $contador, 'paginas' => $paginas])
                ->assertSessionHasNoErrors();
        }

        $this->get('/toner/estadisticas')->assertInertia(fn ($p) => $p
            ->where('estadisticas.totales.reemplazados', 1)
            ->where('estadisticas.totales.paginas', 800)
            ->where('estadisticas.totales.promedio', 800)
            ->where('estadisticas.totales.duracion', 9));
    }

    public function test_el_filtro_por_modelo(): void
    {
        [, $b] = $this->escenario();

        $this->get("/toner/estadisticas?toner={$b->id}")->assertInertia(fn ($p) => $p
            ->where('estadisticas.filtros.toner_id', $b->id)
            ->where('estadisticas.totales.reemplazados', 0)
            ->where('estadisticas.totales.promedio', null)
            ->has('estadisticas.modelos', 1)
            ->has('estadisticas.impresoras', 0)
            ->has('modelos', 2));
    }

    public function test_el_tablero_manda_los_ultimos_6_meses(): void
    {
        $this->escenario();

        $this->get('/')->assertInertia(fn ($p) => $p
            ->component('Tablero')
            ->where('estadisticasToner.periodo.desde', '2026-07-01')
            ->where('estadisticasToner.totales.reemplazados', 4)
            ->has('estadisticasToner.serie', 6)
            ->missing('estadisticasToner.reposicion'));
    }

    public function test_parametros_que_llegan_como_lista_no_rompen_la_pantalla(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/toner/estadisticas?periodo[]=x&fecha[]=y&toner[]=1')->assertOk();
    }
}
