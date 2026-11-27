<?php

namespace App\Services;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\MantenimientoComponente;
use App\Support\Texto;
use App\Support\TiposEquipo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Mantenimientos de PC, impresoras, teléfonos y routers. */
class MantenimientoService
{
    public function __construct(private EquipoService $equipos) {}

    /** Los datos del formulario, recortados. Los componentes cambiados solo se guardan en las PC. */
    public function limpiar(array $datos): array
    {
        $equipo = Equipo::find((int) ($datos['equipo_id'] ?? 0));
        $componentes = [];
        if ($equipo?->tipo === Equipo::PC) {
            foreach ($datos['componentes'] ?? [] as $c) {
                $c = is_array($c) ? $c : [];
                $reparado = ($c['accion'] ?? '') === MantenimientoComponente::REPARADO;
                $componentes[] = [
                    'componente' => Texto::limpio($c['componente'] ?? null),
                    'accion' => $reparado ? MantenimientoComponente::REPARADO : MantenimientoComponente::REEMPLAZADO,
                    'detalle' => $reparado ? '' : Texto::limpio($c['detalle'] ?? null),
                    'anterior' => '',
                ];
            }
        }

        return [
            'equipo_id' => (int) ($datos['equipo_id'] ?? 0) ?: null,
            'fecha' => Texto::limpio($datos['fecha'] ?? null),
            // Una impresora siempre se manda por un problema: no se elige preventivo o correctivo.
            'tipo' => $equipo?->tipo === Equipo::IMPRESORA ? Mantenimiento::CORRECTIVO : Texto::limpio($datos['tipo'] ?? null),
            'descripcion' => Texto::limpio($datos['descripcion'] ?? null),
            'tecnico' => Texto::limpio($datos['tecnico'] ?? null),
            // El proveedor externo solo se registra en las impresoras.
            'proveedor' => $equipo?->tipo === Equipo::IMPRESORA ? Texto::limpio($datos['proveedor'] ?? null) : null,
            'componentes' => $componentes,
        ];
    }

    /** `$tipoEquipo`: el tipo de equipo de la pantalla; sirve para el mensaje y para no mezclar tipos. */
    public function errores(array $d, ?string $tipoEquipo = null, bool $nuevo = false): array
    {
        $errores = [];
        $equipo = $d['equipo_id'] ? Equipo::find($d['equipo_id']) : null;

        if (! $equipo || ($tipoEquipo && $equipo->tipo !== $tipoEquipo)) {
            $tipo = $tipoEquipo ?? $equipo?->tipo;
            $errores['equipo_id'] = $tipo ? 'Elegí '.TiposEquipo::conArticulo($tipo).'.' : 'Elegí el equipo.';
        } elseif ($nuevo && $equipo->estaDeBaja()) {
            $errores['equipo_id'] = 'Ese equipo está de baja: volvelo a dar de alta para registrarle mantenimientos.';
        } elseif ($nuevo && $equipo->tipo === Equipo::IMPRESORA && $equipo->estaEnReparacion()) {
            $errores['equipo_id'] = 'Esa impresora ya está en el proveedor: marcala como reparada cuando vuelva.';
        }

        $impresora = $equipo?->tipo === Equipo::IMPRESORA;
        $mensajeFecha = $impresora ? 'Indicá la fecha en que se envió al proveedor.' : 'Indicá la fecha del mantenimiento.';

        if ($d['fecha'] === '') {
            $errores['fecha'] = $mensajeFecha;
        } elseif (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha'])) {
            $errores['fecha'] = $mensajeFecha;
        } elseif ($d['fecha'] > $this->equipos->hoy()) {
            $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
        }
        if (! in_array($d['tipo'], Mantenimiento::TIPOS, true)) {
            $errores['tipo'] = 'Elegí el tipo de mantenimiento.';
        }
        if ($d['descripcion'] === '') {
            $errores['descripcion'] = $impresora ? 'Contá qué problema tiene la impresora.' : 'Contá qué se hizo.';
        }
        if ($d['tecnico'] === '') {
            $errores['tecnico'] = 'Indicá quién lo hizo.';
        } elseif (mb_strlen($d['tecnico']) > 120) {
            $errores['tecnico'] = 'Es demasiado largo (máximo 120 caracteres).';
        }
        if ($impresora) {
            if ($d['proveedor'] === '') {
                $errores['proveedor'] = 'Indicá a qué proveedor se envió.';
            } elseif (mb_strlen($d['proveedor']) > 120) {
                $errores['proveedor'] = 'Es demasiado largo (máximo 120 caracteres).';
            }
        }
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

    public function crear(array $d): Mantenimiento
    {
        return DB::transaction(function () use ($d) {
            $this->aplicarEnLaPc($d);
            $mantenimiento = Mantenimiento::create(collect($d)->only(['equipo_id', 'fecha', 'tipo', 'descripcion', 'tecnico', 'proveedor'])->all());
            $this->guardarComponentes($mantenimiento, $d['componentes']);
            $this->dejarEnReparacion($mantenimiento);

            return $mantenimiento;
        });
    }

    public function actualizar(Mantenimiento $mantenimiento, array $d): Mantenimiento
    {
        return DB::transaction(function () use ($mantenimiento, $d) {
            $guardados = $mantenimiento->componentes->all();
            // Lo que había antes sale de lo ya guardado; la PC no se toca al editar.
            foreach ($d['componentes'] as &$fila) {
                $previa = collect($guardados)->first(fn ($c) => Texto::normalizar($c->componente) === Texto::normalizar($fila['componente']));
                $fila['anterior'] = $fila['accion'] === MantenimientoComponente::REEMPLAZADO ? ($previa->anterior ?? '') : '';
            }
            unset($fila);

            $mantenimiento->update(collect($d)->only(['equipo_id', 'fecha', 'tipo', 'descripcion', 'tecnico', 'proveedor'])->all());
            $mantenimiento->componentes()->delete();
            $this->guardarComponentes($mantenimiento, $d['componentes']);

            // Si es el último envío de una impresora que sigue en reparación, la lista refleja la corrección.
            $equipo = $mantenimiento->equipo;
            if ($equipo?->estaEnReparacion() && $equipo->tipo === Equipo::IMPRESORA) {
                $ultimo = Mantenimiento::where('equipo_id', $equipo->id)->orderByDesc('fecha')->orderByDesc('id')->first();
                if ($ultimo?->is($mantenimiento)) {
                    $this->dejarEnReparacion($mantenimiento);
                }
            }

            return $mantenimiento;
        });
    }

    /** Las impresoras se mandan a un proveedor: al registrar el envío quedan «En reparación» con la fecha y el problema. */
    private function dejarEnReparacion(Mantenimiento $mantenimiento): void
    {
        $equipo = Equipo::find($mantenimiento->equipo_id);
        if ($equipo?->tipo !== Equipo::IMPRESORA || $equipo->estaDeBaja()) {
            return;
        }
        $equipo->update([
            'estado' => Equipo::REPARACION,
            'fecha_reparacion' => $mantenimiento->fecha,
            'motivo_reparacion' => Str::limit($mantenimiento->descripcion, 119, '…'),
        ]);
    }

    public function eliminar(Mantenimiento $mantenimiento): void
    {
        $mantenimiento->delete();
    }

    /** Técnicos, descripciones y repuestos ya usados, para sugerir al escribir (los más usados primero). */
    public function sugerencias(): array
    {
        $recientes = Mantenimiento::with(['componentes', 'equipo'])->orderByDesc('fecha')->orderByDesc('id')->get();
        $cambiados = $recientes->flatMap->componentes->filter(fn ($c) => $c->accion === MantenimientoComponente::REEMPLAZADO);
        $deImpresoras = $recientes->filter(fn ($m) => $m->equipo?->tipo === Equipo::IMPRESORA);

        return [
            'tecnicos' => Texto::masUsados($recientes->pluck('tecnico')),
            'proveedores' => Texto::masUsados($recientes->pluck('proveedor')),
            // En las impresoras la descripción es el problema; el resto cuenta qué se hizo.
            'descripciones' => Texto::masUsados($recientes->reject(fn ($m) => $deImpresoras->contains($m))->pluck('descripcion')),
            'problemas' => Texto::masUsados($deImpresoras->pluck('descripcion')),
            // Por cuál se reemplazó cada componente: [{ componente, textos: [...] }].
            'reemplazos' => collect(Texto::masUsados($cambiados->pluck('componente')))
                ->map(fn ($componente) => [
                    'componente' => $componente,
                    'textos' => Texto::masUsados(
                        $cambiados->filter(fn ($c) => Texto::normalizar($c->componente) === Texto::normalizar($componente))->pluck('detalle'),
                    ),
                ])
                ->all(),
        ];
    }

    /**
     * Al registrar un mantenimiento, lo reemplazado queda en la ficha de la PC; se guarda en cada fila qué había antes.
     * Editar o eliminar un mantenimiento no toca la PC: uno viejo no debe pisar un cambio más nuevo.
     */
    private function aplicarEnLaPc(array &$d): void
    {
        if (! $d['componentes']) {
            return;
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
    }

    /** «Core i5-12400 Intel»: el componente en una sola línea (nombre, marca y modelo). */
    private function texto($componente): string
    {
        return collect([$componente->nombre, $componente->marca, $componente->modelo])
            ->map(fn ($t) => trim((string) $t))->filter()->implode(' ');
    }

    private function guardarComponentes(Mantenimiento $mantenimiento, array $componentes): void
    {
        foreach (array_values($componentes) as $orden => $c) {
            $mantenimiento->componentes()->create($c + ['orden' => $orden]);
        }
    }
}
