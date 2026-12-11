<?php

namespace App\Services\Equipos;

use App\Models\Toner;
use App\Models\TonerUtilizacion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Consumo y rendimiento de tóner en un período: semanal (un día y los 6 anteriores), mensual (de a 7 días desde el 1)
 * o últimos seis meses calendario. Cuenta las unidades por fecha de reemplazo, así que las instaladas quedan afuera.
 */
class EstadisticasTonerService
{
    private const PERIODOS = ['semanal', 'mensual', 'seis_meses'];

    /**
     * El período que contiene a `$fecha` (por defecto hoy), con sus grupos y las fechas de las flechas.
     * Lanza `ValidationException` si el período o la fecha no son válidos.
     */
    public function periodo(?string $tipo, ?string $fecha): array
    {
        $tipo = $tipo ?: 'seis_meses';
        if (! in_array($tipo, self::PERIODOS, true)) {
            throw ValidationException::withMessages(['periodo' => 'Elegí un período válido.']);
        }

        $hoy = CarbonImmutable::today();
        $dia = $this->fecha($fecha) ?? $hoy;
        $dia = $dia > $hoy ? $hoy : $dia;

        [$desde, $hasta] = match ($tipo) {
            'semanal' => [$dia->subDays(6), $dia],
            // El mes en curso llega hasta hoy.
            'mensual' => [$dia->startOfMonth(), $dia->endOfMonth()->startOfDay()->min($hoy)],
            'seis_meses' => [$dia->startOfMonth()->subMonthsNoOverflow(5), $dia->endOfMonth()->startOfDay()],
        };

        // La fecha que lleva al período de adelante; null si este ya llega hasta hoy.
        $siguiente = $hasta >= $hoy ? null : match ($tipo) {
            'semanal' => $hasta->addDays(7),
            'mensual' => $hasta->addDay(),
            'seis_meses' => $hasta->addDay()->addMonthsNoOverflow(5),
        };

        return [
            'tipo' => $tipo,
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'anterior' => $desde->subDay()->toDateString(),
            'siguiente' => $siguiente?->min($hoy)->toDateString(),
            'grupos' => $this->grupos($tipo, $desde, $hasta),
        ];
    }

    private function fecha(?string $texto): ?CarbonImmutable
    {
        if ($texto === null || $texto === '') {
            return null;
        }
        $f = \DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
        if ($f === false || $f->format('Y-m-d') !== $texto) {
            throw ValidationException::withMessages(['fecha' => 'Indicá una fecha válida.']);
        }

        return CarbonImmutable::instance($f);
    }

    /** Los tramos del gráfico: días (semanal), de a 7 días desde el 1 (mensual) o meses (seis meses). */
    private function grupos(string $tipo, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $grupos = [];
        for ($inicio = $desde; $inicio <= $hasta; $inicio = $fin->addDay()) {
            $fin = match ($tipo) {
                'semanal' => $inicio,
                'mensual' => $inicio->addDays(6)->min($hasta),
                default => $inicio->endOfMonth()->startOfDay(), // seis meses
            };
            $grupos[] = ['desde' => $inicio->toDateString(), 'hasta' => $fin->toDateString()];
        }

        return $grupos;
    }

    public function calcular(?string $periodo = null, ?string $fecha = null, ?int $tonerId = null): array
    {
        $periodo = $this->periodo($periodo, $fecha);
        $grupos = $periodo['grupos'];
        unset($periodo['grupos']);

        $usos = TonerUtilizacion::with('equipo.area', 'equipo.sector')
            ->whereDate('fecha_reemplazo', '>=', $periodo['desde'])
            ->whereDate('fecha_reemplazo', '<=', $periodo['hasta'])
            ->when($tonerId, fn ($consulta) => $consulta->where('toner_id', $tonerId))
            ->get();

        // Todos los modelos del filtro, también los que no tienen datos en el período.
        $modelos = Toner::when($tonerId, fn ($consulta) => $consulta->whereKey($tonerId))
            ->orderBy('marca')->orderBy('modelo')->get()
            ->map(fn (Toner $t) => [
                'id' => $t->id,
                'marca' => $t->marca,
                'modelo' => $t->modelo,
                ...$this->cifras($usos->where('toner_id', $t->id)),
            ]);

        return [
            'periodo' => $periodo,
            'filtros' => ['toner_id' => $tonerId],
            'totales' => $this->cifras($usos),
            'modelos' => $modelos->all(),
            'impresoras' => $this->porImpresora($usos),
            'serie' => array_map(function (array $grupo) use ($usos) {
                $cifras = $this->cifras($usos->filter(
                    fn (TonerUtilizacion $u) => $u->fecha_reemplazo->toDateString() >= $grupo['desde']
                        && $u->fecha_reemplazo->toDateString() <= $grupo['hasta'],
                ));

                return [...$grupo, 'reemplazados' => $cifras['reemplazados'], 'paginas' => $cifras['paginas']];
            }, $grupos),
        ];
    }

    /**
     * Cuántas unidades se reemplazaron y cuánto rindieron. Las páginas y el promedio salen solo de las completas (con
     * contador final y páginas); la duración en días, de todas.
     */
    private function cifras(Collection $usos): array
    {
        $completos = $usos->filter(fn (TonerUtilizacion $u) => $u->contador_final !== null && $u->paginas !== null);
        $paginas = (int) $completos->sum('paginas');
        $duracion = $usos->avg(fn (TonerUtilizacion $u) => $u->fecha_instalacion->diffInDays($u->fecha_reemplazo));

        return [
            'reemplazados' => $usos->count(),
            'completos' => $completos->count(),
            'paginas' => $paginas,
            'promedio' => $completos->isEmpty() ? null : (int) round($paginas / $completos->count()),
            'duracion' => $duracion === null ? null : (int) round($duracion),
        ];
    }

    /** El consumo de cada impresora, de mayor a menor. De una eliminada queda solo el texto guardado en el registro. */
    private function porImpresora(Collection $usos): array
    {
        return $usos
            ->groupBy(fn (TonerUtilizacion $u) => $u->equipo_id ?? $u->impresora)
            ->map(function (Collection $suyos) {
                $u = $suyos->first();
                $cifras = $this->cifras($suyos);

                return [
                    'impresora' => $u->equipo->nombre ?? $u->impresora,
                    'numero' => $u->equipo?->numero_inventario,
                    'area' => $u->equipo?->area?->nombre,
                    'sector' => $u->equipo?->sector?->nombre,
                    'reemplazados' => $cifras['reemplazados'],
                    'completos' => $cifras['completos'],
                    'paginas' => $cifras['paginas'],
                ];
            })
            ->sortBy([['reemplazados', 'desc'], ['paginas', 'desc'], ['impresora', 'asc']])
            ->values()->all();
    }
}
