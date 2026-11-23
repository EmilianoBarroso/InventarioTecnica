<?php

namespace App\Support;

use App\Models\Equipo;

/**
 * Los campos que pide cada tipo de equipo y sus mensajes de error.
 * Es el equivalente en PHP de la configuración de `resources/js/lib/tipos.js`: si cambia una, cambia la otra.
 */
class TiposEquipo
{
    /** Ruta de cada tipo en la dirección (/pc, /impresoras, …). */
    public const RUTAS = [
        Equipo::PC => 'pc',
        Equipo::IMPRESORA => 'impresoras',
        Equipo::TELEFONO => 'telefonos',
        Equipo::ROUTER => 'routers',
    ];

    public static function ruta(string $tipo): string
    {
        return '/'.self::RUTAS[$tipo];
    }

    /** Tipo a partir de la ruta («impresoras» → «impresora»). */
    public static function dePath(string $ruta): ?string
    {
        $tipo = array_search($ruta, self::RUTAS, true);

        return $tipo === false ? null : $tipo;
    }

    /**
     * Campos de cada tipo: [campo => [requerido, mensaje, largo máximo, visible?]].
     * `visible` es una función que recibe los datos (por ejemplo, la IP solo se pide en teléfonos IP).
     */
    public static function campos(string $tipo): array
    {
        $nombre = fn (string $que) => ['requerido' => true, 'error' => "Indicá un nombre para reconocer $que.", 'max' => 120];
        $inventario = ['requerido' => true, 'error' => 'Indicá el número de inventario.', 'max' => 40];
        $ip = fn (array $extra = []) => $extra + ['requerido' => false, 'error' => 'Indicá la IP del equipo.', 'max' => 15];
        $marca = fn (bool $req) => ['requerido' => $req, 'error' => 'Indicá la marca.', 'max' => 80];
        $modelo = fn (bool $req) => ['requerido' => $req, 'error' => 'Indicá el modelo.', 'max' => 80];

        return match ($tipo) {
            Equipo::PC => [
                'nombre' => $nombre('la PC'),
                'numero_inventario' => $inventario,
                'ip' => $ip(['requerido' => true]),
                'version_windows' => ['requerido' => true, 'error' => 'Indicá la versión de Windows.', 'max' => 80],
            ],
            Equipo::IMPRESORA => [
                'nombre' => $nombre('la impresora'),
                'numero_inventario' => $inventario,
                'marca' => $marca(true),
                'modelo' => $modelo(true),
                'ip' => $ip(),
                'toner_id' => ['requerido' => false, 'error' => 'Elegí un tóner de la lista.'],
            ],
            Equipo::TELEFONO => [
                'tipo_telefono' => ['requerido' => true, 'error' => 'Elegí si es analógico o IP.', 'max' => 20],
                'interno' => ['requerido' => true, 'error' => 'Indicá el número de interno.', 'max' => 20],
                'numero_inventario' => $inventario,
                'marca' => $marca(false),
                'modelo' => $modelo(false),
                'ip' => $ip(['requerido' => true, 'visible' => fn (array $d) => ($d['tipo_telefono'] ?? '') === 'ip']),
            ],
            Equipo::ROUTER => [
                'nombre' => $nombre('el router'),
                'numero_inventario' => $inventario,
                'marca' => $marca(true),
                'modelo' => $modelo(true),
                'ip' => $ip(['requerido' => true]),
            ],
        };
    }

    /** «la PC», «el teléfono»: para los mensajes. */
    public static function conArticulo(string $tipo): string
    {
        return match ($tipo) {
            Equipo::PC => 'la PC',
            Equipo::IMPRESORA => 'la impresora',
            Equipo::TELEFONO => 'el teléfono',
            Equipo::ROUTER => 'el router',
        };
    }

    public static function conComponentes(string $tipo): bool
    {
        return $tipo === Equipo::PC;
    }
}
