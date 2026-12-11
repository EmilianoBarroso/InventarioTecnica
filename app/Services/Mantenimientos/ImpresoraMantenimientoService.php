<?php

namespace App\Services\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Support\Texto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mantenimiento de las impresoras: no se arreglan en el hospital, se envían a un proveedor externo.
 * Cada registro es un envío (siempre correctivo, con proveedor y problema) y deja la impresora «En reparación»
 * hasta que se marca como reparada (ver `ImpresoraService::marcarReparada`).
 */
class ImpresoraMantenimientoService extends MantenimientoBase
{
    public function tipo(): string
    {
        return Equipo::IMPRESORA;
    }

    protected function limpiarPropio(array $limpio, array $datos): array
    {
        // Una impresora siempre se manda por un problema: no se elige preventivo o correctivo.
        $limpio['tipo'] = Mantenimiento::CORRECTIVO;
        $limpio['proveedor'] = Texto::limpio($datos['proveedor'] ?? null);

        return $limpio;
    }

    protected function noAdmiteNuevos(Equipo $equipo): ?string
    {
        return $equipo->estaEnReparacion() ? 'Esa impresora ya está en el proveedor: marcala como reparada cuando vuelva.' : null;
    }

    protected function mensajeDescripcion(): string
    {
        return 'Contá qué problema tiene la impresora.';
    }

    protected function erroresPropios(array $d): array
    {
        $errores = [];
        if ($d['fecha_regreso'] && $this->esFechaValida($d['fecha']) && $d['fecha'] > $d['fecha_regreso']) {
            $errores['fecha'] = 'La fecha de envío no puede ser posterior al regreso.';
        }
        if ($d['proveedor'] === '') {
            $errores['proveedor'] = 'Indicá a qué proveedor se envió.';
        } elseif (mb_strlen($d['proveedor']) > 120) {
            $errores['proveedor'] = 'Es demasiado largo (máximo 120 caracteres).';
        }

        return $errores;
    }

    /** Si se elimina el envío en curso (se cargó por error), la impresora deja de figurar «En reparación». */
    public function eliminar(Mantenimiento $mantenimiento): void
    {
        DB::transaction(function () use ($mantenimiento) {
            $equipo = $mantenimiento->equipo;
            // El envío en curso es el último: uno anterior que quedó sin regreso (por una baja) no cuenta.
            $enCurso = $mantenimiento->fecha_regreso === null && $equipo?->estaEnReparacion()
                && Mantenimiento::where('equipo_id', $equipo->id)->orderByDesc('fecha')->orderByDesc('id')->first()?->is($mantenimiento);
            parent::eliminar($mantenimiento);
            if ($enCurso) {
                $equipo->update(['estado' => Equipo::ALTA, 'fecha_reparacion' => null, 'motivo_reparacion' => null]);
            }
        });
    }

    /**
     * Al registrar el envío la impresora queda «En reparación» con la fecha y el problema. Al editar, solo si es el
     * último envío de una impresora que sigue en el proveedor (así la lista refleja la corrección).
     */
    protected function despuesDeGuardar(Mantenimiento $mantenimiento, bool $nuevo): void
    {
        $equipo = Equipo::find($mantenimiento->equipo_id);
        if (! $equipo || $equipo->estaDeBaja()) {
            return;
        }
        if (! $nuevo) {
            $ultimo = Mantenimiento::where('equipo_id', $equipo->id)->orderByDesc('fecha')->orderByDesc('id')->first();
            if (! $equipo->estaEnReparacion() || ! $ultimo?->is($mantenimiento)) {
                return;
            }
        }
        $equipo->update([
            'estado' => Equipo::REPARACION,
            'fecha_reparacion' => $mantenimiento->fecha,
            'motivo_reparacion' => Str::limit($mantenimiento->descripcion, 119, '…'),
        ]);
    }
}
