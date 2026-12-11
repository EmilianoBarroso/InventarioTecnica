<?php

namespace Tests\Feature\Toner;

use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;

/** HU-31 (RF-12): qué abarca cada período y adónde llevan las flechas. */
class PeriodoTonerTest extends TonerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-11');
    }

    public static function periodos(): array
    {
        // consulta, desde, hasta, anterior, siguiente, primer y último grupo, cantidad de grupos
        return [
            'por defecto, julio a diciembre' => ['', '2026-07-01', '2026-12-31', '2026-06-30', null, ['2026-07-01', '2026-07-31'], ['2026-12-01', '2026-12-31'], 6],
            'seis meses anteriores' => ['periodo=seis_meses&fecha=2026-06-30', '2026-01-01', '2026-06-30', '2025-12-31', '2026-12-01', ['2026-01-01', '2026-01-31'], ['2026-06-01', '2026-06-30'], 6],
            'seis meses a fin de mes' => ['periodo=seis_meses&fecha=2026-08-31', '2026-03-01', '2026-08-31', '2026-02-28', '2026-12-11', ['2026-03-01', '2026-03-31'], ['2026-08-01', '2026-08-31'], 6],
            'semana actual' => ['periodo=semanal', '2026-12-05', '2026-12-11', '2026-12-04', null, ['2026-12-05', '2026-12-05'], ['2026-12-11', '2026-12-11'], 7],
            'semana que cruza de mes' => ['periodo=semanal&fecha=2026-12-04', '2026-11-28', '2026-12-04', '2026-11-27', '2026-12-11', ['2026-11-28', '2026-11-28'], ['2026-12-04', '2026-12-04'], 7],
            'semana que cruza de año' => ['periodo=semanal&fecha=2026-01-03', '2025-12-28', '2026-01-03', '2025-12-27', '2026-01-10', ['2025-12-28', '2025-12-28'], ['2026-01-03', '2026-01-03'], 7],
            'mes completo' => ['periodo=mensual&fecha=2026-11-15', '2026-11-01', '2026-11-30', '2026-10-31', '2026-12-01', ['2026-11-01', '2026-11-07'], ['2026-11-29', '2026-11-30'], 5],
            'mes en curso, hasta hoy' => ['periodo=mensual', '2026-12-01', '2026-12-11', '2026-11-30', null, ['2026-12-01', '2026-12-07'], ['2026-12-08', '2026-12-11'], 2],
            'fecha futura, como hoy' => ['periodo=semanal&fecha=2027-03-01', '2026-12-05', '2026-12-11', '2026-12-04', null, ['2026-12-05', '2026-12-05'], ['2026-12-11', '2026-12-11'], 7],
        ];
    }

    #[DataProvider('periodos')]
    public function test_cada_periodo(string $consulta, string $desde, string $hasta, string $anterior, ?string $siguiente, array $primero, array $ultimo, int $grupos): void
    {
        $this->get("/toner/estadisticas?{$consulta}")->assertInertia(fn ($p) => $p
            ->where('estadisticas.periodo.desde', $desde)
            ->where('estadisticas.periodo.hasta', $hasta)
            ->where('estadisticas.periodo.anterior', $anterior)
            ->where('estadisticas.periodo.siguiente', $siguiente)
            ->has('estadisticas.serie', $grupos)
            ->where('estadisticas.serie.0.desde', $primero[0])
            ->where('estadisticas.serie.0.hasta', $primero[1])
            ->where('estadisticas.serie.'.($grupos - 1).'.desde', $ultimo[0])
            ->where('estadisticas.serie.'.($grupos - 1).'.hasta', $ultimo[1]));
    }

    public function test_el_periodo_invalido_da_error(): void
    {
        $this->get('/toner/estadisticas?periodo=anual')
            ->assertSessionHasErrors(['periodo' => 'Elegí un período válido.']);
    }

    public function test_la_fecha_invalida_da_error(): void
    {
        $this->get('/toner/estadisticas?fecha=2026-13-45')
            ->assertSessionHasErrors(['fecha' => 'Indicá una fecha válida.']);
    }
}
