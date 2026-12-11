<?php

namespace App\Services\Mantenimientos;

use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\MantenimientoComponente;
use App\Models\User;
use App\Services\Concerns\ValidaDatos;
use App\Support\Texto;
use App\Support\TiposEquipo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Lo que es igual en el mantenimiento de los cuatro equipos: equipo del tipo correcto y no de baja, tipo,
 * qué se hizo y técnico (un usuario del sistema); la fecha la pone el sistema; alta, edición y eliminación; sugerencias al escribir.
 * Lo propio de cada uno está en su service (`PcMantenimientoService`, `ImpresoraMantenimientoService`…).
 */
abstract class MantenimientoBase
{
    use ValidaDatos;

    /** Columnas de `mantenimientos` que se guardan desde el formulario. */
    protected const COLUMNAS = ['equipo_id', 'fecha', 'tipo', 'descripcion', 'tecnico', 'tecnico_id', 'proveedor'];

    /** El tipo de equipo de este service (`Equipo::PC`, `Equipo::IMPRESORA`…). */
    abstract public function tipo(): string;

    /** El service de mantenimiento del tipo pedido. */
    public static function para(string $tipo): self
    {
        return app(match ($tipo) {
            Equipo::PC => PcMantenimientoService::class,
            Equipo::IMPRESORA => ImpresoraMantenimientoService::class,
            default => throw new \InvalidArgumentException("Tipo de equipo desconocido: {$tipo}"),
        });
    }

    /**
     * Los datos del formulario, recortados. La fecha no se pide al registrar: la pone el sistema (la de hoy). Al editar
     * (`$actual`) se conserva la que ya tiene, llegue lo que llegue, salvo que `$usuario` sea administrador: él puede
     * corregirla (y queda registrado, ver `actualizar`).
     */
    public function limpiar(array $datos, ?Mantenimiento $actual = null, ?User $usuario = null): array
    {
        // El técnico es un usuario del sistema: se elige por id y se guarda también su nombre.
        $tecnico = User::find((int) ($datos['tecnico_id'] ?? 0));

        $fecha = $actual ? $actual->fecha->toDateString() : $this->hoy();
        if ($actual && $usuario && Gate::forUser($usuario)->allows('administrar') && filled($datos['fecha'] ?? null)) {
            $fecha = trim((string) $datos['fecha']);
        }

        $limpio = [
            // Un mantenimiento no se pasa de un equipo a otro: al editar vale el que ya tiene.
            'equipo_id' => $actual ? $actual->equipo_id : ((int) ($datos['equipo_id'] ?? 0) ?: null),
            'fecha' => $fecha,
            // Cuándo volvió una impresora: la fecha de envío no puede quedar después (no se guarda desde acá).
            'fecha_regreso' => $actual?->fecha_regreso?->toDateString(),
            'tipo' => Texto::limpio($datos['tipo'] ?? null),
            'descripcion' => Texto::limpio($datos['descripcion'] ?? null),
            'tecnico_id' => $tecnico?->id,
            'tecnico' => $tecnico->name ?? '',
            // Un técnico desactivado no se elige para un registro nuevo; el que el registro ya tenía, sí se conserva.
            'tecnico_desactivado' => $tecnico !== null && ! $tecnico->activo && $actual?->tecnico_id !== $tecnico->id,
            // Un visor solo consulta: no figura como técnico (salvo en un registro que ya lo tenía).
            'tecnico_visor' => $tecnico !== null && $tecnico->esVisor() && $actual?->tecnico_id !== $tecnico->id,
            'proveedor' => null,
            'componentes' => [],
            // Si es un alta (no una edición): hay reglas que solo valen al registrar (ver `PcMantenimientoService`).
            'nuevo' => $actual === null,
        ];

        return $this->limpiarPropio($limpio, $datos);
    }

    /** Lo que cada equipo agrega o cambia al limpiar (componentes de la PC, proveedor de la impresora…). */
    protected function limpiarPropio(array $limpio, array $datos): array
    {
        return $limpio;
    }

    /** `$nuevo`: si es un alta (al editar no se revisa si el equipo está de baja). */
    public function errores(array $d, bool $nuevo = false): array
    {
        $errores = [];
        $equipo = $d['equipo_id'] ? Equipo::find($d['equipo_id']) : null;

        if (! $equipo || $equipo->tipo !== $this->tipo()) {
            $errores['equipo_id'] = 'Elegí '.TiposEquipo::conArticulo($this->tipo()).'.';
        } elseif ($nuevo && $equipo->estaDeBaja()) {
            $errores['equipo_id'] = 'Ese equipo está de baja: volvelo a dar de alta para registrarle mantenimientos.';
        } elseif ($nuevo && ($aviso = $this->noAdmiteNuevos($equipo))) {
            $errores['equipo_id'] = $aviso;
        }

        if (! $this->esFechaValida($d['fecha'])) {
            $errores['fecha'] = 'Indicá una fecha válida.';
        } elseif ($d['fecha'] > $this->hoy()) {
            $errores['fecha'] = 'La fecha no puede ser posterior a hoy.';
        }

        if (! in_array($d['tipo'], Mantenimiento::TIPOS, true)) {
            $errores['tipo'] = 'Elegí el tipo de mantenimiento.';
        }
        if ($d['descripcion'] === '') {
            $errores['descripcion'] = $this->mensajeDescripcion();
        }
        if ($d['tecnico_id'] === null) {
            $errores['tecnico_id'] = 'Elegí el técnico.';
        } elseif ($d['tecnico_desactivado'] ?? false) {
            $errores['tecnico_id'] = 'Ese técnico está desactivado: elegí otro.';
        } elseif ($d['tecnico_visor'] ?? false) {
            $errores['tecnico_id'] = 'Ese usuario es solo de consulta: elegí otro.';
        }

        return $errores + $this->erroresPropios($d);
    }

    /** Una fecha `AAAA-MM-DD` que existe en el calendario. */
    protected function esFechaValida(string $fecha): bool
    {
        $f = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $f !== false && $f->format('Y-m-d') === $fecha;
    }

    /** Si el equipo (de alta) no admite un mantenimiento nuevo, el aviso; si lo admite, null. */
    protected function noAdmiteNuevos(Equipo $equipo): ?string
    {
        return null;
    }

    protected function mensajeDescripcion(): string
    {
        return 'Contá qué se hizo.';
    }

    /** Lo que cada equipo valida además de lo común (componentes, proveedor…). */
    protected function erroresPropios(array $d): array
    {
        return [];
    }

    public function crear(array $d): Mantenimiento
    {
        return DB::transaction(function () use ($d) {
            $d = $this->antesDeCrear($d);
            $mantenimiento = Mantenimiento::create(collect($d)->only(self::COLUMNAS)->all());
            $this->guardarComponentes($mantenimiento, $d['componentes']);
            $this->despuesDeGuardar($mantenimiento, true);

            return $mantenimiento;
        });
    }

    /** `$usuario`: quien edita; si cambia la fecha, queda registrado en `cambiosFecha`. */
    public function actualizar(Mantenimiento $mantenimiento, array $d, ?User $usuario = null): Mantenimiento
    {
        return DB::transaction(function () use ($mantenimiento, $d, $usuario) {
            $d = $this->antesDeActualizar($mantenimiento, $d);
            $fechaAnterior = $mantenimiento->fecha->toDateString();
            $descripcionAnterior = $mantenimiento->descripcion;
            $mantenimiento->update(collect($d)->only(self::COLUMNAS)->all());
            if ($d['fecha'] !== $fechaAnterior) {
                // La descripción es la de antes de guardar: si en la misma edición se cambió, la original queda acá.
                $mantenimiento->cambiosFecha()->create([
                    'fecha_anterior' => $fechaAnterior, 'fecha_nueva' => $d['fecha'],
                    'user_id' => $usuario?->id, 'usuario' => $usuario->name ?? '', 'descripcion' => $descripcionAnterior,
                ]);
            }
            $mantenimiento->componentes()->delete();
            $this->guardarComponentes($mantenimiento, $d['componentes']);
            $this->despuesDeGuardar($mantenimiento, false);

            return $mantenimiento;
        });
    }

    /** Lo que cada equipo hace antes de guardar un mantenimiento nuevo (la PC actualiza sus componentes). */
    protected function antesDeCrear(array $d): array
    {
        return $d;
    }

    /** Lo que cada equipo hace antes de guardar la edición de un mantenimiento. */
    protected function antesDeActualizar(Mantenimiento $mantenimiento, array $d): array
    {
        return $d;
    }

    /** Lo que cada equipo hace después de guardar (la impresora queda «En reparación»). */
    protected function despuesDeGuardar(Mantenimiento $mantenimiento, bool $nuevo): void {}

    public function eliminar(Mantenimiento $mantenimiento): void
    {
        $mantenimiento->delete();
    }

    /**
     * Los técnicos (los usuarios del sistema, por nombre) para el desplegable, y las descripciones, proveedores y
     * repuestos ya usados, para sugerir al escribir (los más usados primero).
     */
    public function sugerencias(): array
    {
        $recientes = Mantenimiento::with(['componentes', 'equipo'])->orderByDesc('fecha')->orderByDesc('id')->get();
        $cambiados = $recientes->flatMap->componentes->filter(fn ($c) => $c->accion === MantenimientoComponente::REEMPLAZADO);
        $deImpresoras = $recientes->filter(fn ($m) => $m->equipo?->tipo === Equipo::IMPRESORA);

        return [
            'tecnicos' => User::tecnicos()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['id' => $u->id, 'nombre' => $u->name])->all(),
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

    private function guardarComponentes(Mantenimiento $mantenimiento, array $componentes): void
    {
        foreach (array_values($componentes) as $orden => $c) {
            $mantenimiento->componentes()->create($c + ['orden' => $orden]);
        }
    }
}
