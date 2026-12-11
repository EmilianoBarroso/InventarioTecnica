<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Support\ComponentesPrincipales;
use App\Support\SistemasOperativos;
use App\Support\Texto;

/**
 * Las PC y los servidores (una PC con `clasificacion` servidor): sus campos, sus componentes y el envío a reparación
 * (se arreglan en el hospital y siguen de alta).
 */
class PcService extends EquipoBase
{
    public function tipo(): string
    {
        return Equipo::PC;
    }

    public function campos(): array
    {
        return [
            // PC o servidor. Se elige en el alta y después no se cambia (ver `limpiarPropio`).
            'clasificacion' => ['requerido' => true, 'error' => 'Elegí si es una PC o un servidor.', 'opciones' => array_keys(Equipo::CLASIFICACIONES)],
            // En la PC, el nombre es el nombre de red (cómo figura en la red del hospital).
            'nombre' => ['requerido' => true, 'error' => 'Indicá el nombre de red de la PC.', 'max' => 120],
            'numero_inventario' => $this->campoInventario(),
            'ip' => $this->campoIp(['requerido' => true]),
            'sistema_operativo' => ['requerido' => true, 'error' => 'Elegí el sistema operativo.', 'opciones' => SistemasOperativos::OPCIONES],
        ];
    }

    /** Un servidor necesita su propio mensaje en el nombre de red. */
    public function errores(array $d, ?int $ignorarId = null): array
    {
        $errores = parent::errores($d, $ignorarId);
        if (($d['clasificacion'] ?? '') === Equipo::CLASE_SERVIDOR && ($d['nombre'] ?? '') === '') {
            $errores['nombre'] = 'Indicá el nombre de red del servidor.';
        }

        return $errores;
    }

    protected function limpiarPropio(array $limpio, array $datos, ?Equipo $actual): array
    {
        // La clasificación no se cambia: al editar se conserva la guardada, llegue lo que llegue.
        if ($actual) {
            $limpio['clasificacion'] = $actual->clasificacion;
        }
        // La ubicación física es solo de los servidores: en una PC queda vacía, aunque llegue.
        $limpio['ubicacion_fisica'] = $this->pideUbicacionFisica($limpio)
            ? Texto::limpio($datos['ubicacion_fisica'] ?? null)
            : null;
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
     * más de uno del mismo tipo (dos RAM), todos piden los mismos campos. De los demás solo la marca es obligatoria.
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
            } elseif ($c['marca'] === '') {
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
        [$este, $esa, $del] = $equipo->esServidor() ? ['Ese servidor', 'volvelo', 'del servidor'] : ['Esa PC', 'volvela', 'de la PC'];

        if ($equipo->estaDeBaja()) {
            $errores['fecha'] = "$este está de baja: $esa a dar de alta antes.";
        } elseif ($equipo->estaEnReparacion()) {
            $errores['fecha'] = "$este ya está en reparación.";
        } elseif ($fecha === '') {
            $errores['fecha'] = 'Indicá desde cuándo está en reparación.';
        } elseif (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $f) || ! checkdate((int) $f[2], (int) $f[3], (int) $f[1])) {
            $errores['fecha'] = 'Indicá una fecha válida.';
        } elseif ($fecha > $this->hoy()) {
            $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
        } elseif ($fecha < $equipo->created_at->toDateString()) {
            $errores['fecha'] = "La fecha no puede ser anterior al alta $del.";
        }
        if ($motivo === '') {
            $errores['motivo'] = 'Contá qué le pasa.';
        } elseif (mb_strlen($motivo) > 120) {
            $errores['motivo'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        $this->lanzar($errores);

        $equipo->update(['estado' => Equipo::REPARACION, 'fecha_reparacion' => $fecha, 'motivo_reparacion' => $motivo]);

        return $equipo;
    }
}
