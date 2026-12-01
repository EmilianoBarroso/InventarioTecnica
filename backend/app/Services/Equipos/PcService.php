<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Support\ComponentesPrincipales;
use App\Support\SistemasOperativos;
use App\Support\Texto;

/** Las PC: sus campos, sus componentes y el envío a reparación (se arreglan en el hospital y siguen de alta). */
class PcService extends EquipoBase
{
    /** Componentes cuya marca puede quedar vacía (ya normalizados con Texto::normalizar). */
    private const SIN_MARCA_OBLIGATORIA = ['disco'];

    public function tipo(): string
    {
        return Equipo::PC;
    }

    public function campos(): array
    {
        return [
            // En la PC, el nombre es el nombre de red (cómo figura en la red del hospital).
            'nombre' => ['requerido' => true, 'error' => 'Indicá el nombre de red de la PC.', 'max' => 120],
            'numero_inventario' => $this->campoInventario(),
            'ip' => $this->campoIp(['requerido' => true]),
            'sistema_operativo' => ['requerido' => true, 'error' => 'Elegí el sistema operativo.', 'opciones' => SistemasOperativos::OPCIONES],
        ];
    }

    protected function limpiarPropio(array $limpio, array $datos): array
    {
        $limpio['componentes'] = collect($datos['componentes'] ?? [])
            ->filter(fn ($c) => is_array($c))
            ->map(fn ($c) => [
                'tipo' => Texto::limpio($c['tipo'] ?? null),
                'nombre' => Texto::limpio($c['nombre'] ?? null),
                'marca' => Texto::limpio($c['marca'] ?? null),
                'modelo' => Texto::limpio($c['modelo'] ?? null),
            ])
            ->values()
            ->all();

        return $limpio;
    }

    /**
     * Los componentes principales (ver `ComponentesPrincipales`) tienen que estar y con sus campos completos; si hay
     * más de uno del mismo tipo (dos RAM), todos piden los mismos campos. De los demás solo la marca es obligatoria
     * (salvo en el disco).
     */
    protected function erroresPropios(array $d): array
    {
        $errores = [];
        $componentes = $d['componentes'] ?? [];

        foreach (array_keys(ComponentesPrincipales::PRINCIPALES) as $tipo) {
            $config = ComponentesPrincipales::de($tipo);
            $esta = collect($componentes)->contains(fn ($c) => Texto::normalizar($c['tipo']) === Texto::normalizar($tipo));
            if (! $esta) {
                $errores['componentes'] ??= $config['falta'];
            }
        }

        foreach ($componentes as $i => $c) {
            if ($c['tipo'] === '') {
                $errores["componentes.$i.tipo"] = 'Indicá qué componente es.';
            } elseif (mb_strlen($c['tipo']) > 80) {
                $errores["componentes.$i.tipo"] = 'Es demasiado largo (máximo 80 caracteres).';
            }
            $principal = ComponentesPrincipales::de($c['tipo']);
            if ($principal) {
                foreach ($principal['campos'] as $campo => $mensaje) {
                    if ($c[$campo] === '') {
                        $errores["componentes.$i.$campo"] = $mensaje;
                    }
                }
            } elseif ($c['marca'] === '' && ! in_array(Texto::normalizar($c['tipo']), self::SIN_MARCA_OBLIGATORIA, true)) {
                $errores["componentes.$i.marca"] = 'Indicá la marca.';
            }
            foreach (['nombre' => 120, 'marca' => 80, 'modelo' => 80] as $campo => $max) {
                if (mb_strlen($c[$campo]) > $max && ! isset($errores["componentes.$i.$campo"])) {
                    $errores["componentes.$i.$campo"] = "Es demasiado largo (máximo $max caracteres).";
                }
            }
        }

        return $errores;
    }

    /** Al editar, los componentes se reemplazan por los del formulario. */
    protected function despuesDeGuardar(Equipo $equipo, array $d, bool $nuevo): void
    {
        if (! $nuevo) {
            $equipo->componentes()->delete();
        }
        foreach (array_values($d['componentes'] ?? []) as $orden => $c) {
            $equipo->componentes()->create($c + ['orden' => $orden]);
        }
    }

    /** Manda una PC a reparación: sigue en el inventario, de alta, pero fuera de servicio por ahora. */
    public function enviarAReparacion(Equipo $equipo, array $datos): Equipo
    {
        $fecha = Texto::limpio($datos['fecha'] ?? null);
        $motivo = Texto::limpio($datos['motivo'] ?? null);
        $errores = [];

        if ($equipo->estaDeBaja()) {
            $errores['fecha'] = 'Esa PC está de baja: volvela a dar de alta antes.';
        } elseif ($equipo->estaEnReparacion()) {
            $errores['fecha'] = 'Esa PC ya está en reparación.';
        } elseif ($fecha === '') {
            $errores['fecha'] = 'Indicá desde cuándo está en reparación.';
        } elseif ($fecha > $this->hoy()) {
            $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
        } elseif ($fecha < $equipo->created_at->toDateString()) {
            $errores['fecha'] = 'La fecha no puede ser anterior al alta de la PC.';
        }
        if ($motivo === '') {
            $errores['motivo'] = 'Contá qué le pasa.';
        }
        $this->lanzar($errores);

        $equipo->update(['estado' => Equipo::REPARACION, 'fecha_reparacion' => $fecha, 'motivo_reparacion' => $motivo]);

        return $equipo;
    }
}
