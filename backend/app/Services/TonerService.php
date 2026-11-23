<?php

namespace App\Services;

use App\Models\Toner;
use App\Support\Texto;
use Illuminate\Validation\ValidationException;

/** Stock de tóner: cantidad, mínimo, entradas y salidas. */
class TonerService
{
    private function entero(mixed $valor): ?int
    {
        $texto = Texto::limpio($valor);

        return preg_match('/^\d+$/', $texto) ? (int) $texto : null;
    }

    public function limpiar(array $datos): array
    {
        return [
            'marca' => Texto::limpio($datos['marca'] ?? null),
            'modelo' => Texto::limpio($datos['modelo'] ?? null),
            'cantidad' => $this->entero($datos['cantidad'] ?? null),
            'minimo' => $this->entero($datos['minimo'] ?? null),
        ];
    }

    public function errores(array $d, ?int $ignorarId = null): array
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
        if ($d['cantidad'] === null) {
            $errores['cantidad'] = 'La cantidad tiene que ser un número entero, 0 o más.';
        }
        if ($d['minimo'] === null) {
            $errores['minimo'] = 'El mínimo tiene que ser un número entero, 0 o más.';
        }
        if ($d['marca'] !== '' && $d['modelo'] !== '' && ! isset($errores['modelo'])) {
            $repetido = Toner::query()
                ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
                ->get()
                ->contains(fn ($t) => Texto::normalizar($t->marca) === Texto::normalizar($d['marca'])
                    && Texto::normalizar($t->modelo) === Texto::normalizar($d['modelo']));
            if ($repetido) {
                $errores['modelo'] = 'Ya cargaste ese tóner. Registrá una entrada en su stock.';
            }
        }

        return $errores;
    }

    /** No se elimina un tóner que alguna impresora usa. */
    public function eliminar(Toner $toner): void
    {
        $impresoras = $toner->impresoras()->get();
        if ($impresoras->isNotEmpty()) {
            $usan = $impresoras->map(fn ($i) => "«{$i->nombre}»")->implode(', ');
            throw ValidationException::withMessages([
                'general' => "No se puede eliminar «{$toner->marca} {$toner->modelo}»: lo usa $usan. Cambiá el tóner de esa impresora primero.",
            ]);
        }
        $toner->delete();
    }

    /** Entrada (llegó tóner) o salida (se usó). Una salida no puede superar el stock. */
    public function registrarMovimiento(Toner $toner, string $tipo, mixed $cantidad): Toner
    {
        $n = $this->entero($cantidad);
        if ($n === null || $n < 1) {
            throw ValidationException::withMessages(['cantidad' => 'Indicá cuántas unidades, un número entero de 1 o más.']);
        }
        if ($tipo === 'salida' && $n > $toner->cantidad) {
            throw ValidationException::withMessages([
                'cantidad' => $toner->cantidad === 0 ? 'No queda stock de este tóner.' : "Solo quedan {$toner->cantidad} en stock.",
            ]);
        }
        $toner->update(['cantidad' => $tipo === 'salida' ? $toner->cantidad - $n : $toner->cantidad + $n]);

        return $toner;
    }
}
