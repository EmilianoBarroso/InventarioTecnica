<?php

namespace App\Services\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\MantenimientoComponente;
use App\Support\Texto;

/**
 * Mantenimiento de las PC: además de lo común, los «Componentes cambiados». Al registrar, lo reemplazado queda en
 * la ficha de la PC y en cada fila se guarda qué había antes. Editar o eliminar no toca la PC.
 */
class PcMantenimientoService extends MantenimientoBase
{
    public function tipo(): string
    {
        return Equipo::PC;
    }

    protected function limpiarPropio(array $limpio, array $datos): array
    {
        foreach ($datos['componentes'] ?? [] as $c) {
            $c = is_array($c) ? $c : [];
            $reparado = ($c['accion'] ?? '') === MantenimientoComponente::REPARADO;
            $limpio['componentes'][] = [
                'componente' => Texto::limpio($c['componente'] ?? null),
                'accion' => $reparado ? MantenimientoComponente::REPARADO : MantenimientoComponente::REEMPLAZADO,
                'detalle' => $reparado ? '' : Texto::limpio($c['detalle'] ?? null),
                'anterior' => '',
            ];
        }

        return $limpio;
    }

    protected function erroresPropios(array $d): array
    {
        $errores = [];
        foreach ($d['componentes'] as $i => $c) {
            if ($c['componente'] === '') {
                $errores["componentes.$i.componente"] = 'Indicá qué componente es.';
            } elseif ($c['accion'] === MantenimientoComponente::REEMPLAZADO && $c['detalle'] === '') {
                $errores["componentes.$i.detalle"] = 'Indicá por cuál se reemplazó.';
            } elseif (mb_strlen($c['componente']) > 80 || mb_strlen($c['detalle']) > 200) {
                $errores["componentes.$i.componente"] = 'Es demasiado largo.';
            }
        }

        return $errores;
    }

    /**
     * Al registrar un mantenimiento, lo reemplazado queda en la ficha de la PC; se guarda en cada fila qué había antes.
     * Editar o eliminar un mantenimiento no toca la PC: uno viejo no debe pisar un cambio más nuevo.
     */
    protected function antesDeCrear(array $d): array
    {
        if (! $d['componentes']) {
            return $d;
        }
        $pc = Equipo::with('componentes')->findOrFail($d['equipo_id']);
        foreach ($d['componentes'] as &$fila) {
            if ($fila['accion'] !== MantenimientoComponente::REEMPLAZADO) {
                continue;
            }
            $actual = $pc->componentes->first(fn ($c) => Texto::normalizar($c->tipo) === Texto::normalizar($fila['componente']));
            $fila['anterior'] = $actual ? $this->texto($actual) : '';
            // El texto libre queda en «nombre» del componente; marca y modelo se vacían porque ya no corresponden al anterior.
            if ($actual) {
                $actual->update(['nombre' => $fila['detalle'], 'marca' => '', 'modelo' => '']);
            } else {
                $pc->componentes()->create([
                    'tipo' => $fila['componente'], 'nombre' => $fila['detalle'], 'marca' => '', 'modelo' => '',
                    'orden' => $pc->componentes->count(),
                ]);
            }
        }
        unset($fila);
        $pc->touch();

        return $d;
    }

    /** Lo que había antes sale de lo ya guardado; la PC no se toca al editar. */
    protected function antesDeActualizar(Mantenimiento $mantenimiento, array $d): array
    {
        $guardados = $mantenimiento->componentes->all();
        foreach ($d['componentes'] as &$fila) {
            $previa = collect($guardados)->first(fn ($c) => Texto::normalizar($c->componente) === Texto::normalizar($fila['componente']));
            $fila['anterior'] = $fila['accion'] === MantenimientoComponente::REEMPLAZADO ? ($previa->anterior ?? '') : '';
        }
        unset($fila);

        return $d;
    }

    /** «Core i5-12400 Intel»: el componente en una sola línea (nombre, marca y modelo). */
    private function texto($componente): string
    {
        return collect([$componente->nombre, $componente->marca, $componente->modelo])
            ->map(fn ($t) => trim((string) $t))->filter()->implode(' ');
    }
}
