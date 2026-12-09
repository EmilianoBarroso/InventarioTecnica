<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use App\Support\Texto;
use Illuminate\Support\Facades\DB;

/**
 * Los teléfonos fijos: marca, modelo, IP y el N.º de interno, que no se repite. Todos los datos son obligatorios.
 * No tienen mantenimiento: llevan un historial con sus intervenciones y todo lo que les cambia.
 */
class TelefonoService extends EquipoBase
{
    /** Los datos del aparato: si se editan, quedan en el historial como «Modificación de datos». */
    private const DATOS_DEL_APARATO = ['marca' => 'Marca', 'modelo' => 'Modelo', 'numero_inventario' => 'N.º de inventario', 'ip' => 'IP'];

    public function tipo(): string
    {
        return Equipo::TELEFONO;
    }

    public function campos(): array
    {
        return [
            'interno' => ['requerido' => true, 'error' => 'Indicá el número de interno.', 'max' => 20],
            'numero_inventario' => $this->campoInventario(),
            'marca' => $this->campoMarca(true),
            'modelo' => $this->campoModelo(true),
            'ip' => $this->campoIp(['requerido' => true]),
        ];
    }

    /** El teléfono no tiene nombre propio: se lo reconoce por su interno. */
    protected function limpiarPropio(array $limpio, array $datos, ?Equipo $actual): array
    {
        $limpio['nombre'] = 'Interno '.$limpio['interno'];

        return $limpio;
    }

    public function llevaHistorial(): bool
    {
        return true;
    }

    /** Cada movimiento guarda el área, el sector y el interno de ese momento; en el Depósito, además, dónde estaba. */
    public function instantanea(Equipo $equipo): array
    {
        return [
            'area' => $equipo->area()->value('nombre'),
            'sector' => $equipo->sector()->value('nombre'),
            'interno' => $equipo->interno,
        ] + ($equipo->estaDeBaja() ? ['ubicacion' => $equipo->ubicacion_deposito] : []);
    }

    /** Una edición deja un movimiento si cambió la asignación (área, sector o interno) y otro si cambió el aparato. */
    public function actualizar(Equipo $equipo, array $d, ?User $usuario = null): Equipo
    {
        return DB::transaction(function () use ($equipo, $d, $usuario) {
            $foto = fn () => $this->instantanea($equipo) + $equipo->only(array_keys(self::DATOS_DEL_APARATO));
            $antes = $foto();
            parent::actualizar($equipo, $d, $usuario);
            $ahora = $foto();
            $cambio = fn (string $campo) => (string) $antes[$campo] !== (string) $ahora[$campo];

            if ($cambio('area') || $cambio('sector') || $cambio('interno')) {
                $this->registrarTraslado($equipo, [
                    'area_anterior' => $antes['area'], 'sector_anterior' => $antes['sector'], 'interno_anterior' => $antes['interno'],
                ], $usuario);
            }

            $cambios = [];
            foreach (self::DATOS_DEL_APARATO as $campo => $etiqueta) {
                if ($cambio($campo)) {
                    $cambios[] = "$etiqueta: ".($antes[$campo] ?: 'Sin indicar').' → '.($ahora[$campo] ?: 'Sin indicar');
                }
            }
            if ($cambios) {
                $this->registrarMovimiento($equipo, EquipoMovimiento::MODIFICACION, ['cambios' => implode(' · ', $cambios)], $usuario);
            }

            return $equipo;
        });
    }

    /** Lo que se le hizo al teléfono, a nombre de `$usuario`. Vale también con el teléfono en el Depósito. */
    public function registrarIntervencion(Equipo $equipo, array $datos, ?User $usuario = null): Equipo
    {
        $descripcion = Texto::limpio($datos['descripcion'] ?? null);
        $error = match (true) {
            $descripcion === '' => 'Contá qué se hizo.',
            mb_strlen($descripcion) > 300 => 'Es demasiado largo (máximo 300 caracteres).',
            default => null,
        };
        $this->lanzar($error ? ['descripcion' => $error] : []);

        $this->registrarMovimiento($equipo, EquipoMovimiento::INTERVENCION, ['observaciones' => $descripcion], $usuario);

        return $equipo;
    }

    /** Además del N.º de inventario y la IP, el interno no se repite entre los teléfonos de alta. */
    public function erroresUnicos(array $d, ?int $ignorarId = null): array
    {
        $errores = [];
        $interno = Texto::limpio($d['interno'] ?? null);
        if ($interno !== '') {
            $mismo = $this->otrosEquipos($ignorarId)->reject->estaDeBaja()
                ->first(fn ($e) => $e->tipo === Equipo::TELEFONO && Texto::simplificar($e->interno) === Texto::simplificar($interno));
            if ($mismo) {
                $errores['interno'] = "Ese interno ya lo tiene el teléfono N.º {$mismo->numero_inventario}.";
            }
        }

        return $errores + parent::erroresUnicos($d, $ignorarId);
    }
}
