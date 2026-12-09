<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use App\Support\Texto;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Los equipos de red: routers, switches y access points (columna `clasificacion`). Cada uno pide sus propios campos.
 * No tienen mantenimiento: llevan un historial de movimientos, así que la ubicación y la IP se cambian solo con
 * `cambiarUbicacion` y `cambiarIp`, no desde la edición. El resto de las reglas son las comunes de `EquipoBase`.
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

    protected function llevaHistorial(): bool
    {
        return true;
    }

    public function camposFijos(): array
    {
        return ['ip', 'area', 'sector', 'ubicacion_fisica'];
    }

    /** El mensaje del nombre habla del router, el switch o el access point. Al editar no se revisa lo que no cambia. */
    public function errores(array $d, ?int $ignorarId = null): array
    {
        $errores = parent::errores($d, $ignorarId);
        if ($ignorarId) {
            $errores = Arr::except($errores, $this->camposFijos());
        }
        $que = Equipo::queEs($d['clasificacion'] ?? null);
        if ($que && ($d['nombre'] ?? '') === '') {
            $errores['nombre'] = $this->campoNombre($que)['error'];
        }

        return $errores;
    }

    /**
     * Pasa un equipo de alta a otra área, sector o ubicación física (el switch no tiene). El área y el sector se crean
     * si no existen. Queda como un movimiento nuevo, con lo que había antes y lo de ahora, a nombre de `$usuario`.
     */
    public function cambiarUbicacion(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        if ($equipo->estaDeBaja()) {
            $this->lanzar(['general' => 'Ese equipo está en el Depósito: su ubicación se indica al volver a darlo de alta.']);
        }

        $destino = ['area' => Texto::limpio($datos['area'] ?? null), 'sector' => Texto::limpio($datos['sector'] ?? null)];
        $errores = $this->erroresUbicacion($destino);
        $fisica = null;
        if ($this->pideUbicacionFisica($equipo->only('clasificacion'))) {
            $fisica = Texto::limpio($datos['ubicacion_fisica'] ?? null);
            $errores += $this->erroresUbicacionFisica($fisica, Equipo::queEs($equipo->clasificacion));
        }
        $this->lanzar($errores);

        $antes = [
            'area_anterior' => $equipo->area->nombre, 'sector_anterior' => $equipo->sector?->nombre,
            'ubicacion_fisica_anterior' => $equipo->ubicacion_fisica,
        ];
        $igual = fn (?string $a, ?string $b) => Texto::normalizar($a ?? '') === Texto::normalizar($b ?? '');
        if ($igual($destino['area'], $antes['area_anterior']) && $igual($destino['sector'], $antes['sector_anterior'])
            && ($fisica === null || $fisica === (string) $antes['ubicacion_fisica_anterior'])) {
            $this->lanzar(['general' => 'Es la misma ubicación que tiene ahora.']);
        }

        return DB::transaction(function () use ($equipo, $destino, $fisica, $antes, $usuario) {
            $ubicaciones = app(UbicacionService::class);
            $area = $ubicaciones->area($destino['area']);
            $sector = $ubicaciones->sector($area, $destino['sector']);

            $equipo->update(['area_id' => $area->id, 'sector_id' => $sector->id, 'ubicacion_fisica' => $fisica]);
            $this->registrarTraslado($equipo, $antes + ['area' => $area->nombre, 'sector' => $sector->nombre], $usuario);

            return $equipo;
        });
    }

    /** El movimiento de un cambio de ubicación. También cuando el equipo se mueve porque se elimina su área o sector. */
    public function registrarTraslado(Equipo $equipo, array $datos, ?User $usuario): void
    {
        $this->registrarMovimiento($equipo, EquipoMovimiento::TRASLADO, $datos + [
            'ubicacion_fisica' => $equipo->ubicacion_fisica,
        ], $usuario);
    }

    /**
     * Cambia la IP: válida, distinta de la actual y libre. Queda como un movimiento nuevo a nombre de `$usuario`.
     * Vale también en el Depósito, para poder volver a dar de alta un equipo cuya IP ya usa otro.
     */
    public function cambiarIp(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $ip = Texto::limpio($datos['ip'] ?? null);
        $error = match (true) {
            $ip === '' => 'Indicá la IP del equipo.',
            ! $this->esIpValida($ip) => 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.',
            $ip === $equipo->ip => 'Es la misma IP que tiene ahora.',
            default => $this->erroresUnicos(['ip' => $ip], $equipo->id)['ip'] ?? null,
        };
        $this->lanzar($error ? ['ip' => $error] : []);

        return DB::transaction(function () use ($equipo, $ip, $usuario) {
            $anterior = $equipo->ip;
            $equipo->update(['ip' => $ip]);
            $this->registrarMovimiento($equipo, EquipoMovimiento::IP, ['ip_anterior' => $anterior, 'ip' => $ip], $usuario);

            return $equipo;
        });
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
