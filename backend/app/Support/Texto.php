<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Comparaciones de texto sin importar mayúsculas ni tildes (igual que `lib/utils.js` en el front). */
class Texto
{
    /** Quita tildes y pasa a minúsculas: «Guardía» y «guardia» son iguales. */
    public static function normalizar(mixed $texto): string
    {
        return trim(Str::lower(Str::ascii((string) ($texto ?? ''))));
    }

    /** Como `normalizar`, y además sin signos ni espacios repetidos: «PC-ADM 04» y «pc adm 04» son iguales. */
    public static function simplificar(mixed $texto): string
    {
        $limpio = preg_replace('/[^a-z0-9 ]/', ' ', self::normalizar($texto));

        return trim(preg_replace('/\s+/', ' ', $limpio));
    }

    /** Texto recortado; lo que no es texto (null, números) pasa a texto o queda vacío. */
    public static function limpio(mixed $valor): string
    {
        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    /** Valores únicos (sin importar mayúsculas ni tildes), los más usados primero; se conserva la grafía más reciente. */
    public static function masUsados(iterable $textos): array
    {
        $grupos = [];
        foreach ($textos as $texto) {
            $texto = self::limpio($texto);
            if ($texto === '') {
                continue;
            }
            $clave = self::normalizar($texto);
            $grupos[$clave] ??= ['texto' => $texto, 'veces' => 0];
            $grupos[$clave]['veces']++;
        }
        uasort($grupos, fn ($a, $b) => $b['veces'] <=> $a['veces'] ?: strcasecmp($a['texto'], $b['texto']));

        return array_values(array_map(fn ($g) => $g['texto'], $grupos));
    }
}
