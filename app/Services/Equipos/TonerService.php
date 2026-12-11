<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\Toner;
use App\Models\TonerCompra;
use App\Models\TonerUtilizacion;
use App\Models\User;
use App\Services\Concerns\ValidaDatos;
use App\Support\Texto;
use Illuminate\Support\Facades\DB;

/**
 * Stock de tóner: stock inicial + compras − instalaciones. Las compras traen su precio; el stock solo baja al
 * instalar un tóner en una impresora (cada instalación cierra la anterior con fecha y contador de páginas).
 * Cada escritura recalcula `cantidad` desde los movimientos, nunca suma ni resta sobre lo guardado.
 */
class TonerService
{
    use ValidaDatos;

    private const MAXIMO_UNIDADES = 99999;

    private const MAXIMO_CONTADOR = 99999999;

    private function entero(mixed $valor): ?int
    {
        $texto = Texto::limpio($valor);

        return preg_match('/^\d+$/', $texto) ? (int) $texto : null;
    }

    /** Un precio en pesos con coma o punto decimal («1234,50», «1234.5»); null si no es un número. */
    private function precio(mixed $valor): ?float
    {
        $texto = str_replace(',', '.', Texto::limpio($valor));

        return preg_match('/^\d+(\.\d{1,2})?$/', $texto) ? (float) $texto : null;
    }

    /** Una fecha `AAAA-MM-DD` que existe en el calendario. */
    private function esFechaValida(string $fecha): bool
    {
        $f = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        return $f !== false && $f->format('Y-m-d') === $fecha;
    }

    private function miles(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    /** Sin `cantidad` en los datos (al editar un modelo con movimientos) no se toca el stock inicial. */
    public function limpiar(array $datos): array
    {
        $limpio = [
            'marca' => Texto::limpio($datos['marca'] ?? null),
            'modelo' => Texto::limpio($datos['modelo'] ?? null),
            'minimo' => $this->entero($datos['minimo'] ?? null),
        ];
        if (array_key_exists('cantidad', $datos)) {
            $limpio['cantidad'] = $this->entero($datos['cantidad']);
        }

        return $limpio;
    }

    public function errores(array $d, ?Toner $actual = null): array
    {
        $errores = [];
        if ($d['marca'] === '') {
            $errores['marca'] = 'Indicá la marca.';
        } elseif (mb_strlen($d['marca']) > 80) {
            $errores['marca'] = 'Es demasiado largo (máximo 80 caracteres).';
        }
        if ($d['modelo'] === '') {
            $errores['modelo'] = 'Indicá el modelo.';
        } elseif (mb_strlen($d['modelo']) > 80) {
            $errores['modelo'] = 'Es demasiado largo (máximo 80 caracteres).';
        }
        // El alta pide el stock inicial; la edición solo si el modelo todavía no tiene movimientos.
        if ((! $actual || array_key_exists('cantidad', $d)) && (($d['cantidad'] ?? null) === null || $d['cantidad'] > self::MAXIMO_UNIDADES)) {
            $errores['cantidad'] = ($d['cantidad'] ?? null) === null
                ? 'La cantidad tiene que ser un número entero, 0 o más.'
                : 'La cantidad no puede pasar de '.self::MAXIMO_UNIDADES.'.';
        }
        if ($d['minimo'] === null || $d['minimo'] > self::MAXIMO_UNIDADES) {
            $errores['minimo'] = $d['minimo'] === null
                ? 'El mínimo tiene que ser un número entero, 0 o más.'
                : 'El mínimo no puede pasar de '.self::MAXIMO_UNIDADES.'.';
        }
        if ($d['marca'] !== '' && $d['modelo'] !== '' && ! isset($errores['modelo'])) {
            $repetido = Toner::query()
                ->when($actual, fn ($q) => $q->whereKeyNot($actual->id))
                ->get()
                ->contains(fn ($t) => Texto::normalizar($t->marca) === Texto::normalizar($d['marca'])
                    && Texto::normalizar($t->modelo) === Texto::normalizar($d['modelo']));
            if ($repetido) {
                $errores['modelo'] = 'Ya cargaste ese tóner. Registrá una compra en su stock.';
            }
        }

        return $errores;
    }

    /** `stock_inicial` + compradas − instaladas. */
    public function calcularStock(Toner $toner): int
    {
        $compradas = (int) TonerCompra::where('toner_id', $toner->id)->sum('cantidad');
        $instaladas = TonerUtilizacion::where('toner_id', $toner->id)->count();

        return $toner->stock_inicial + $compradas - $instaladas;
    }

    private function recalcular(Toner $toner): Toner
    {
        $toner->update(['cantidad' => $this->calcularStock($toner)]);

        return $toner;
    }

    /** Un modelo nuevo: lo cargado como cantidad es su stock inicial. */
    public function crear(array $d): Toner
    {
        return Toner::create([
            'marca' => $d['marca'], 'modelo' => $d['modelo'], 'minimo' => $d['minimo'],
            'stock_inicial' => $d['cantidad'], 'cantidad' => $d['cantidad'],
        ]);
    }

    /** Marca, modelo y mínimo; el stock inicial solo mientras el modelo no tenga compras ni instalaciones. */
    public function actualizar(Toner $toner, array $d): Toner
    {
        return DB::transaction(function () use ($toner, $d) {
            $toner = Toner::lockForUpdate()->findOrFail($toner->id);
            $cambios = ['marca' => $d['marca'], 'modelo' => $d['modelo'], 'minimo' => $d['minimo']];
            if (isset($d['cantidad']) && ! $this->tieneMovimientos($toner)) {
                $cambios['stock_inicial'] = $d['cantidad'];
            }
            $toner->update($cambios);

            return $this->recalcular($toner);
        });
    }

    public function tieneMovimientos(Toner $toner): bool
    {
        return $toner->compras()->exists() || $toner->utilizaciones()->exists();
    }

    /** No se elimina un tóner que alguna impresora usa ni uno con compras o instalaciones. */
    public function eliminar(Toner $toner): void
    {
        $impresoras = $toner->impresoras()->get();
        if ($impresoras->isNotEmpty()) {
            $usan = $impresoras->map(fn ($i) => "«{$i->nombre}»")->implode(', ');
            $this->lanzar([
                'general' => "No se puede eliminar «{$toner->marca} {$toner->modelo}»: lo usa $usan. Cambiá el tóner de esa impresora primero.",
            ]);
        }
        if ($this->tieneMovimientos($toner)) {
            $this->lanzar([
                'general' => "No se puede eliminar «{$toner->marca} {$toner->modelo}»: tiene compras o instalaciones registradas.",
            ]);
        }
        if (TonerUtilizacion::where('toner_anterior_id', $toner->id)->exists()) {
            $this->lanzar([
                'general' => "No se puede eliminar «{$toner->marca} {$toner->modelo}»: figura como tóner anterior en el historial.",
            ]);
        }
        DB::transaction(function () use ($toner) {
            // Las del Depósito que lo tenían quedan sin tóner (se les elige otro si vuelven).
            Equipo::deTipo(Equipo::IMPRESORA)->deBaja()->where('toner_id', $toner->id)->update(['toner_id' => null]);
            $toner->delete();
        });
    }

    private function nombreDe(?User $usuario): string
    {
        return $usuario->name ?? EquipoMovimiento::SIN_REGISTRAR;
    }

    /** Llegó tóner: fecha (no futura), cantidad y precio unitario. Suma al stock. */
    public function registrarCompra(Toner $toner, array $datos, ?User $usuario = null): TonerCompra
    {
        $fecha = Texto::limpio($datos['fecha'] ?? null);
        $cantidad = $this->entero($datos['cantidad'] ?? null);
        $precio = $this->precio($datos['precio_unitario'] ?? null);

        $errores = [];
        if (! $this->esFechaValida($fecha)) {
            $errores['fecha'] = 'Indicá una fecha válida.';
        } elseif ($fecha > $this->hoy()) {
            $errores['fecha'] = 'La fecha no puede ser futura.';
        }
        if ($cantidad === null || $cantidad < 1 || $cantidad > self::MAXIMO_UNIDADES) {
            $errores['cantidad'] = 'Indicá cuántas unidades, un número entero de 1 o más.';
        }
        if (Texto::limpio($datos['precio_unitario'] ?? null) === '') {
            $errores['precio_unitario'] = 'Indicá el precio unitario.';
        } elseif ($precio === null || $precio <= 0) {
            $errores['precio_unitario'] = 'El precio tiene que ser un número mayor a 0, con hasta 2 decimales.';
        } elseif ($precio >= 10_000_000_000) {
            $errores['precio_unitario'] = 'El precio es demasiado alto.';
        }
        $this->lanzar($errores);

        return DB::transaction(function () use ($toner, $fecha, $cantidad, $precio, $usuario) {
            $toner = Toner::lockForUpdate()->findOrFail($toner->id);
            $compra = $toner->compras()->create([
                'fecha' => $fecha, 'cantidad' => $cantidad, 'precio_unitario' => $precio,
                'user_id' => $usuario?->id, 'usuario' => $this->nombreDe($usuario),
            ]);
            $this->recalcular($toner);

            return $compra;
        });
    }

    /** No se puede si el stock quedaría negativo. El permiso (administrador) lo pide la ruta. */
    public function eliminarCompra(TonerCompra $compra): void
    {
        DB::transaction(function () use ($compra) {
            $toner = Toner::lockForUpdate()->findOrFail($compra->toner_id);
            $quedaria = $this->calcularStock($toner) - $compra->cantidad;
            if ($quedaria < 0) {
                $this->lanzar(['general' => 'No se puede eliminar: el stock quedaría en −'.abs($quedaria).'.']);
            }
            $compra->delete();
            $this->recalcular($toner);
        });
    }

    /**
     * Instala un tóner en una impresora: cierra el registro abierto (con la misma fecha y contador) y abre uno nuevo.
     * El rendimiento es contador final − inicial; si el contador es menor (se reinició o se cambió la placa), se pide
     * cuántas páginas imprimió según el informe. La impresora pasa a usar ese tóner y el stock baja una unidad.
     */
    public function instalar(array $datos, ?User $usuario = null): TonerUtilizacion
    {
        $fecha = Texto::limpio($datos['fecha'] ?? null);
        $contador = $this->entero($datos['contador'] ?? null);

        return DB::transaction(function () use ($datos, $fecha, $contador, $usuario) {
            $errores = [];

            $impresora = Equipo::deTipo(Equipo::IMPRESORA)->lockForUpdate()->find($this->entero($datos['equipo_id'] ?? null));
            if (! $impresora) {
                $errores['equipo_id'] = 'Elegí la impresora.';
            } elseif ($impresora->estado === Equipo::BAJA) {
                $errores['equipo_id'] = 'Esa impresora está en el Depósito.';
            } elseif ($impresora->estado === Equipo::REPARACION) {
                $errores['equipo_id'] = 'Está en reparación: instalá el tóner cuando vuelva.';
            }

            $toner = Toner::lockForUpdate()->find($this->entero($datos['toner_id'] ?? null));
            if (! $toner) {
                $errores['toner_id'] = 'Elegí el tóner.';
            } elseif ($this->calcularStock($toner) < 1) {
                $errores['toner_id'] = "No queda stock de {$toner->marca} {$toner->modelo}. Registrá una compra primero.";
            }

            $abierto = $impresora && ! isset($errores['equipo_id'])
                ? TonerUtilizacion::where('equipo_id', $impresora->id)->whereNull('fecha_reemplazo')->latest('id')->first()
                : null;

            if (! $this->esFechaValida($fecha)) {
                $errores['fecha'] = 'Indicá una fecha válida.';
            } elseif ($fecha > $this->hoy()) {
                $errores['fecha'] = 'La fecha no puede ser futura.';
            } elseif ($abierto && $fecha < $abierto->fecha_instalacion->toDateString()) {
                $errores['fecha'] = 'La fecha no puede ser anterior a la instalación del tóner actual ('.$abierto->fecha_instalacion->format('d/m/Y').').';
            }

            if (Texto::limpio($datos['contador'] ?? null) === '') {
                $errores['contador'] = 'Indicá el contador de páginas.';
            } elseif ($contador === null || $contador > self::MAXIMO_CONTADOR) {
                $errores['contador'] = 'El contador tiene que ser un número entero, 0 o más.';
            }

            $paginas = null;
            if ($abierto && $contador !== null && $contador <= self::MAXIMO_CONTADOR) {
                if ($contador >= $abierto->contador_inicial) {
                    $paginas = $contador - $abierto->contador_inicial;
                } else {
                    $paginas = $this->entero($datos['paginas'] ?? null);
                    if ($paginas === null || $paginas > self::MAXIMO_CONTADOR) {
                        $errores['paginas'] = 'El contador es menor que el de la instalación ('.$this->miles($abierto->contador_inicial).'): indicá cuántas páginas imprimió según el informe.';
                    }
                }
            }
            $this->lanzar($errores);

            if ($abierto) {
                $abierto->update(['fecha_reemplazo' => $fecha, 'contador_final' => $contador, 'paginas' => $paginas]);
            }
            $nueva = TonerUtilizacion::create([
                'toner_id' => $toner->id, 'equipo_id' => $impresora->id,
                'impresora' => "{$impresora->numero_inventario} · {$impresora->nombre}",
                'fecha_instalacion' => $fecha, 'contador_inicial' => $contador,
                'toner_anterior_id' => $impresora->toner_id,
                'user_id' => $usuario?->id, 'usuario' => $this->nombreDe($usuario),
            ]);
            if ($impresora->toner_id !== $toner->id) {
                $impresora->update(['toner_id' => $toner->id]);
            }
            $this->recalcular($toner);

            return $nueva;
        });
    }

    /**
     * Solo la última instalación de la impresora (el permiso de administrador lo pide la ruta): devuelve la unidad al stock, reabre el
     * registro anterior (sin fecha, contador final ni páginas) y la impresora vuelve a usar el tóner de antes.
     */
    public function anularInstalacion(TonerUtilizacion $utilizacion): void
    {
        DB::transaction(function () use ($utilizacion) {
            // Bloqueos en el mismo orden que `instalar` (impresora, tóner, registro), antes de leer o calcular.
            $impresora = $utilizacion->equipo_id === null ? null : Equipo::lockForUpdate()->find($utilizacion->equipo_id);
            $toner = Toner::lockForUpdate()->findOrFail($utilizacion->toner_id);
            $utilizacion = TonerUtilizacion::lockForUpdate()->findOrFail($utilizacion->id);
            if ($utilizacion->equipo_id === null) {
                $this->lanzar(['general' => 'No se puede anular: la impresora ya no existe.']);
            }
            $ultima = (int) TonerUtilizacion::where('equipo_id', $utilizacion->equipo_id)->max('id');
            if ($ultima !== $utilizacion->id) {
                $this->lanzar(['general' => 'Solo se puede anular la última instalación de la impresora.']);
            }

            $anterior = TonerUtilizacion::where('equipo_id', $utilizacion->equipo_id)
                ->where('id', '<', $utilizacion->id)->orderByDesc('id')->first();
            $anterior?->update(['fecha_reemplazo' => null, 'contador_final' => null, 'paginas' => null]);

            // Si la impresora ya usa otro tóner (se lo cambiaron a mano), no se toca.
            if ($impresora && $impresora->toner_id === $utilizacion->toner_id) {
                $impresora->update(['toner_id' => $utilizacion->toner_anterior_id]);
            }

            $utilizacion->delete();
            $this->recalcular($toner);
        });
    }
}
