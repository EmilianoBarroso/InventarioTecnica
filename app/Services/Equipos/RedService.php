<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Support\Texto;

/**
 * Los equipos de red: routers, switches y access points (columna `clasificacion`). Cada uno pide sus propios campos;
 * el resto de las reglas son las comunes de `EquipoBase`.
 */
class RedService extends EquipoBase
{
    public function tipo(): string
    {
        return Equipo::RED;
    }

    public function campos(): array
    {
        $esDe = fn (string ...$clases) => fn (array $d) => in_array($d['clasificacion'] ?? '', $clases, true);

        return [
            // Router, switch o access point. Se elige en el alta y después no se cambia (ver `limpiar`).
            'clasificacion' => ['requerido' => true, 'error' => 'Elegí el tipo de equipo.', 'opciones' => array_keys(Equipo::CLASIFICACIONES_RED)],
            'nombre' => $this->campoNombre('el equipo de red'),
            'numero_inventario' => $this->campoInventario(),
            'marca' => $this->campoMarca(true),
            'modelo' => $this->campoModelo(true),
            'puertos' => ['requerido' => true, 'error' => 'Indicá la cantidad de bocas.', 'visible' => $esDe(Equipo::CLASE_ROUTER, Equipo::CLASE_SWITCH)],
            'wifi' => ['requerido' => true, 'error' => 'Indicá si tiene Wi-Fi.', 'opciones' => ['si', 'no'], 'visible' => $esDe(Equipo::CLASE_ROUTER)],
            'ip' => $this->campoIp(['requerido' => true]),
        ];
    }

    /** El tipo de equipo no se cambia: al editar vale el guardado, también para saber qué campos corresponden. */
    public function limpiar(array $datos, ?Equipo $actual = null): array
    {
        if ($actual) {
            $datos['clasificacion'] = $actual->clasificacion;
        }

        return parent::limpiar($datos, $actual);
    }

    protected function limpiarPropio(array $limpio, array $datos, ?Equipo $actual): array
    {
        // Como los campos que el tipo no usa, la ubicación física queda vacía en un switch, aunque llegue.
        $limpio['ubicacion_fisica'] = $this->pideUbicacionFisica($limpio) ? Texto::limpio($datos['ubicacion_fisica'] ?? null) : null;

        return $limpio;
    }

    /** El mensaje del nombre habla del router, el switch o el access point. */
    public function errores(array $d, ?int $ignorarId = null): array
    {
        $errores = parent::errores($d, $ignorarId);
        $que = Equipo::queEs($d['clasificacion'] ?? null);
        if ($que && ($d['nombre'] ?? '') === '') {
            $errores['nombre'] = $this->campoNombre($que)['error'];
        }

        return $errores;
    }

    protected function erroresPropios(array $d): array
    {
        $puertos = (string) ($d['puertos'] ?? '');
        if ($puertos !== '' && ! preg_match('/^[1-9]\d{0,2}$/', $puertos)) {
            return ['puertos' => 'La cantidad de bocas es un número entero de 1 a 999.'];
        }

        return [];
    }
}
