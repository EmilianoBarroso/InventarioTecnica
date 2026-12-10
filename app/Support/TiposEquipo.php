<?php

namespace App\Support;

use App\Models\Equipo;

/**
 * Rutas y nombres de cada tipo de equipo. Los campos y las reglas de cada uno están en su service
 * (`App\Services\Equipos\PcService`, `ImpresoraService`…).
 */
class TiposEquipo
{
    /** Ruta de cada tipo en la dirección (/pc, /impresoras, …). */
    public const RUTAS = [
        Equipo::PC => 'pc',
        Equipo::IMPRESORA => 'impresoras',
        Equipo::TELEFONO => 'telefonos',
        Equipo::RED => 'equipos-de-red',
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

    /** Los teléfonos y los equipos de red no tienen mantenimiento: ni historial, ni pantallas, ni reglas. */
    public static function conMantenimiento(string $tipo): bool
    {
        return in_array($tipo, [Equipo::PC, Equipo::IMPRESORA], true);
    }

    /** «la PC», «el teléfono»: para los mensajes. */
    public static function conArticulo(string $tipo): string
    {
        return match ($tipo) {
            Equipo::PC => 'la PC',
            Equipo::IMPRESORA => 'la impresora',
            Equipo::TELEFONO => 'el teléfono',
            Equipo::RED => 'el equipo de red',
            default => throw new \InvalidArgumentException("Tipo de equipo desconocido: {$tipo}"),
        };
    }
}
