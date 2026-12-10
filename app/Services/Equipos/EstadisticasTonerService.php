<?php

namespace App\Services\Equipos;

use App\Models\Toner;
use App\Models\TonerCompra;
use App\Models\TonerUtilizacion;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Estadísticas de tóner para planificar las compras: consumo, rendimiento, costo por página y compra sugerida
 * de cada modelo en un período. Consumidos = instalaciones con fecha en el período; páginas y rendimiento salen de
 * los tóner reemplazados en el período.
 */
class EstadisticasTonerService
{
    /** Los meses por los que se proyecta la compra sugerida (compras semestrales). */
    public const MESES_A_CUBRIR = 6;

    private const DIAS_POR_MES = 30.4;

    /** Hasta hoy y desde seis meses atrás, o el rango pedido. Lanza `ValidationException` si no es válido. */
    public function periodo(?string $desde, ?string $hasta): array
    {
        $hoy = CarbonImmutable::today();
        $hasta = $this->fecha($hasta, 'hasta') ?? $hoy;
        $desde = $this->fecha($desde, 'desde') ?? $hasta->subMonthsNoOverflow(self::MESES_A_CUBRIR)->addDay();

        if ($desde > $hasta) {
            throw ValidationException::withMessages(['desde' => 'La fecha Desde no puede ser posterior a Hasta.']);
        }

        return [$desde, $hasta];
    }

    private function fecha(?string $texto, string $campo): ?CarbonImmutable
    {
        if ($texto === null || $texto === '') {
            return null;
        }
        $f = \DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
        if ($f === false || $f->format('Y-m-d') !== $texto) {
            throw ValidationException::withMessages([$campo => 'Indicá una fecha válida.']);
        }

        return CarbonImmutable::instance($f);
    }

    public function calcular(?string $desde = null, ?string $hasta = null): array
    {
        [$desde, $hasta] = $this->periodo($desde, $hasta);
        $ini = $desde->toDateString();
        $fin = $hasta->toDateString();
        $meses = max(1, ($desde->diffInDays($hasta) + 1) / self::DIAS_POR_MES);

        $instaladas = TonerUtilizacion::whereBetween('fecha_instalacion', [$ini, $fin])->get(['toner_id', 'fecha_instalacion']);
        $reemplazadas = TonerUtilizacion::whereBetween('fecha_reemplazo', [$ini, $fin])->whereNotNull('paginas')->get(['toner_id', 'paginas']);
        $compras = TonerCompra::whereBetween('fecha', [$ini, $fin])->get(['toner_id', 'cantidad', 'precio_unitario']);

        $modelos = Toner::conResumen()->orderBy('marca')->orderBy('modelo')->get()->map(function (Toner $t) use ($instaladas, $reemplazadas, $compras, $meses, $fin) {
            $consumidos = $instaladas->where('toner_id', $t->id)->count();
            $cerradas = $reemplazadas->where('toner_id', $t->id);
            $paginas = (int) $cerradas->sum('paginas');
            $rendimiento = $cerradas->count() ? (int) round($paginas / $cerradas->count()) : null;
            // El último precio de compra hasta el final del período (el del modelo puede ser posterior).
            $precio = TonerCompra::where('toner_id', $t->id)->where('fecha', '<=', $fin)->orderByDesc('fecha')->orderByDesc('id')->value('precio_unitario');
            $precio = $precio === null ? null : (float) $precio;
            $sugerida = max(0, (int) ceil($consumidos / $meses * self::MESES_A_CUBRIR) + $t->minimo - $t->cantidad);

            return [
                'id' => $t->id,
                'marca' => $t->marca,
                'modelo' => $t->modelo,
                'consumidos' => $consumidos,
                'reemplazados' => $cerradas->count(),
                'paginas' => $paginas,
                'rendimiento' => $rendimiento,
                'precio' => $precio,
                'costo_por_pagina' => $precio !== null && $rendimiento ? round($precio / $rendimiento, 2) : null,
                'gasto' => round($compras->where('toner_id', $t->id)->sum(fn ($c) => $c->cantidad * (float) $c->precio_unitario), 2),
                'stock' => $t->cantidad,
                'minimo' => $t->minimo,
                'bajo_minimo' => $t->estaBajo(),
                'sugerida' => $sugerida,
                'requiere_reposicion' => $sugerida > 0,
            ];
        })->values();

        // Primero los que ya están bajo el mínimo, después los que más conviene comprar.
        $reposicion = $modelos->where('requiere_reposicion', true)
            ->sortBy([['bajo_minimo', 'desc'], ['sugerida', 'desc'], ['marca', 'asc'], ['modelo', 'asc']])->values();

        $reemplazos = $reemplazadas->count();

        return [
            'desde' => $ini,
            'hasta' => $fin,
            'meses' => round($meses, 1),
            'totales' => [
                'consumidos' => $instaladas->count(),
                'paginas' => (int) $reemplazadas->sum('paginas'),
                'rendimiento' => $reemplazos ? (int) round($reemplazadas->sum('paginas') / $reemplazos) : null,
                'gasto' => round($modelos->sum('gasto'), 2),
                'para_reponer' => $reposicion->count(),
            ],
            'modelos' => $modelos->all(),
            'reposicion' => $reposicion->all(),
            'por_mes' => $this->porMes($desde, $hasta, $instaladas),
        ];
    }

    /** Instalaciones de cada mes del período (los meses sin consumo cuentan 0). */
    private function porMes(CarbonImmutable $desde, CarbonImmutable $hasta, $instaladas): array
    {
        $cuenta = $instaladas->countBy(fn ($u) => $u->fecha_instalacion->format('Y-m'));
        $meses = [];
        for ($mes = $desde->startOfMonth(); $mes <= $hasta; $mes = $mes->addMonth()) {
            $meses[] = ['mes' => $mes->format('Y-m'), 'valor' => $cuenta->get($mes->format('Y-m'), 0)];
        }

        return $meses;
    }
}
