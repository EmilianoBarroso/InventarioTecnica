<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\Toner;
use App\Models\User;
use App\Support\Texto;
use Illuminate\Support\Facades\DB;

/**
 * Las impresoras: sus campos y el tóner que usan. No se arreglan en el hospital: se mandan a un proveedor externo
 * (ver `ImpresoraMantenimientoService`) y, cuando vuelven, se marcan como reparadas guardando cuándo y qué les hizo.
 */
class ImpresoraService extends EquipoBase
{
    public function tipo(): string
    {
        return Equipo::IMPRESORA;
    }

    public function campos(): array
    {
        return [
            'nombre' => $this->campoNombre('la impresora'),
            'numero_inventario' => $this->campoInventario(),
            'marca' => $this->campoMarca(true),
            'modelo' => $this->campoModelo(true),
            'ip' => $this->campoIp(),
            'toner_id' => ['requerido' => false, 'error' => 'Elegí un tóner de la lista.'],
        ];
    }

    protected function limpiarPropio(array $limpio, array $datos, ?Equipo $actual): array
    {
        // Vacío = sin tóner; algo que no es un número entero queda en 0 y falla en la validación.
        $toner = (string) $limpio['toner_id'];
        $limpio['toner_id'] = $toner === '' ? null : (ctype_digit($toner) ? (int) $toner : 0);

        return $limpio;
    }

    protected function erroresPropios(array $d): array
    {
        if ($d['toner_id'] !== null && ! Toner::whereKey($d['toner_id'])->exists()) {
            return ['toner_id' => 'Elegí un tóner de la lista.'];
        }

        return [];
    }

    /** Si se da de baja estando en el proveedor, el envío queda cerrado con esa aclaración. */
    protected function alDarDeBaja(Equipo $equipo, array $datos): array
    {
        $envio = $equipo->estaEnReparacion()
            ? Mantenimiento::where('equipo_id', $equipo->id)->whereNull('fecha_regreso')->orderByDesc('fecha')->orderByDesc('id')->first()
            : null;

        return [[], function (?User $usuario) use ($envio) {
            if ($envio) {
                // Solo si sigue abierto: una devolución registrada recién no se pisa.
                Mantenimiento::whereKey($envio->id)->whereNull('fecha_regreso')
                    ->update(['fecha_regreso' => $this->hoy(), 'resultado' => 'Se dio de baja sin volver del proveedor.']);
            }

            return [];
        }];
    }

    /** Vuelve del proveedor: en el último envío se guarda cuándo volvió y qué le hicieron. */
    public function marcarReparada(Equipo $equipo, array $datos = []): Equipo
    {
        $this->exigirEnReparacion($equipo);

        $envio = Mantenimiento::where('equipo_id', $equipo->id)->whereNull('fecha_regreso')->orderByDesc('fecha')->orderByDesc('id')->first();
        $fecha = Texto::limpio($datos['fecha'] ?? null) ?: $this->hoy();
        $resultado = Texto::limpio($datos['resultado'] ?? null);

        if ($envio) {
            $errores = [];
            if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $f) || ! checkdate((int) $f[2], (int) $f[3], (int) $f[1])) {
                $errores['fecha'] = 'Indicá la fecha en que volvió.';
            } elseif ($fecha > $this->hoy()) {
                $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
            } elseif ($fecha < $envio->fecha->toDateString()) {
                $errores['fecha'] = 'La fecha no puede ser anterior al envío.';
            }
            if (mb_strlen($resultado) > 300) {
                $errores['resultado'] = 'Es demasiado largo (máximo 300 caracteres).';
            }
            $this->lanzar($errores);
        }

        DB::transaction(function () use ($equipo, $envio, $fecha, $resultado) {
            $envio?->update(['fecha_regreso' => $fecha, 'resultado' => $resultado ?: null]);
            $this->volverAAlta($equipo);
        });

        return $equipo;
    }
}
