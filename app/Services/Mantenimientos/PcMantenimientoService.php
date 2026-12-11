<?php

namespace App\Services\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\MantenimientoComponente;
use App\Support\ComponentesPrincipales;
use App\Support\Texto;

/**
 * Mantenimiento de las PC: además de lo común, los «Componentes cambiados». Al registrar, lo reemplazado queda en
 * la ficha de la PC y en cada fila se guarda qué había antes. Editar o eliminar no toca la PC.
 *
 * Si se reemplaza el procesador, la memoria RAM o el disco (ver `ComponentesPrincipales`), se cargan los mismos campos
 * que en el alta de la PC (con los mismos mensajes) y la ficha queda completa. `detalle` (por cuál se reemplazó) se arma
 * con esos campos para el historial y el buscador. Los otros componentes siguen con un texto libre en `detalle`.
 */
class PcMantenimientoService extends MantenimientoBase
{
    /** Largo máximo de cada campo del componente reemplazado (así `detalle`, que los junta, entra en 200 caracteres). */
    private const MAXIMO_CAMPO = 60;

    public function tipo(): string
    {
        return Equipo::PC;
    }

    protected function limpiarPropio(array $limpio, array $datos): array
    {
        foreach (is_array($datos['componentes'] ?? null) ? $datos['componentes'] : [] as $c) {
            $c = is_array($c) ? $c : [];
            $componente = Texto::limpio($c['componente'] ?? null);
            $principal = ComponentesPrincipales::nombre($componente);
            $fila = [
                'componente' => $principal ?? $componente,
                'accion' => ($c['accion'] ?? '') === MantenimientoComponente::REPARADO ? MantenimientoComponente::REPARADO : MantenimientoComponente::REEMPLAZADO,
                'detalle' => '',
                'nombre' => '',
                'marca' => '',
                'modelo' => '',
                'anterior' => '',
            ];

            if ($fila['accion'] === MantenimientoComponente::REEMPLAZADO) {
                $fila['detalle'] = Texto::limpio($c['detalle'] ?? null);
                if ($principal) {
                    foreach (ComponentesPrincipales::ORDEN[$principal] as $campo) {
                        $fila[$campo] = Texto::limpio($c[$campo] ?? null);
                    }
                    // Con los campos cargados, el texto se arma con ellos. Sin ninguno, queda el texto libre de un
                    // mantenimiento viejo al editarlo; al registrar uno nuevo, `erroresPropios` pide los campos.
                    $conCampos = collect(ComponentesPrincipales::ORDEN[$principal])->contains(fn ($campo) => $fila[$campo] !== '');
                    if ($conCampos || $limpio['nuevo']) {
                        $fila['detalle'] = ComponentesPrincipales::texto($principal, $fila);
                    }
                }
            }
            $limpio['componentes'][] = $fila;
        }

        return $limpio;
    }

    protected function erroresPropios(array $d): array
    {
        $errores = [];
        foreach ($d['componentes'] as $i => $c) {
            if ($c['componente'] === '') {
                $errores["componentes.$i.componente"] = 'Elegí el componente.';

                continue;
            }
            if (mb_strlen($c['componente']) > 80) {
                $errores["componentes.$i.componente"] = 'Es demasiado largo.';

                continue;
            }
            if ($c['accion'] !== MantenimientoComponente::REEMPLAZADO) {
                continue;
            }

            $config = ComponentesPrincipales::de($c['componente']);
            $deMantenimientoViejo = $c['detalle'] !== '' && $c['nombre'] === '' && $c['marca'] === '' && $c['modelo'] === '';
            if ($config && ! $deMantenimientoViejo) {
                foreach ($config['campos'] as $campo => $mensaje) {
                    if ($c[$campo] === '') {
                        $errores["componentes.$i.$campo"] = $mensaje;
                    }
                }
                foreach (ComponentesPrincipales::ORDEN[ComponentesPrincipales::nombre($c['componente'])] as $campo) {
                    if (mb_strlen($c[$campo]) > self::MAXIMO_CAMPO && ! isset($errores["componentes.$i.$campo"])) {
                        $errores["componentes.$i.$campo"] = 'Es demasiado largo (máximo '.self::MAXIMO_CAMPO.' caracteres).';
                    }
                }
            } elseif ($c['detalle'] === '') {
                $errores["componentes.$i.detalle"] = 'Indicá por cuál se reemplazó.';
            } elseif (mb_strlen($c['detalle']) > 200) {
                $errores["componentes.$i.detalle"] = 'Es demasiado largo.';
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
            $fila['anterior'] = $actual ? ComponentesPrincipales::texto($actual->tipo, $actual->only(['nombre', 'marca', 'modelo'])) : '';
            // El procesador, la RAM y el disco pasan a la ficha con sus campos (el procesador no tiene «nombre»). El texto
            // libre de los otros queda en «nombre» del componente y se vacían marca y modelo, que ya no corresponden.
            $nuevos = ComponentesPrincipales::nombre($fila['componente'])
                ? ['nombre' => $fila['nombre'], 'marca' => $fila['marca'], 'modelo' => $fila['modelo']]
                : ['nombre' => $fila['detalle'], 'marca' => '', 'modelo' => ''];
            if ($actual) {
                $actual->update($nuevos);
            } else {
                // Se suma a la lista cargada: otra fila del mismo componente lo actualiza en vez de crear otro.
                $pc->componentes->push($pc->componentes()->create(['tipo' => $fila['componente'], 'orden' => $pc->componentes->count()] + $nuevos));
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
}
