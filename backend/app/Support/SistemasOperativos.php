<?php

namespace App\Support;

/**
 * Los sistemas operativos que se pueden elegir para una PC (lista cerrada, sin texto libre).
 * Equivale a `SISTEMAS_OPERATIVOS` de `resources/js/lib/equipo.js`: si cambia uno, cambia el otro.
 */
class SistemasOperativos
{
    public const OPCIONES = ['Windows 7', 'Windows 10', 'Windows 11', 'Linux'];

    /**
     * El sistema que corresponde a lo que se escribía antes en «Versión de Windows» («Windows 11 Pro» → «Windows 11»).
     * Windows 8, XP y Vista pasan a «Windows 7» (anteriores a Windows 10). Lo que no se reconoce pasa a «Windows 11».
     */
    public static function desde(?string $version): string
    {
        $v = Texto::normalizar($version);

        return match (true) {
            (bool) preg_match('/windows\s*11/', $v) => 'Windows 11',
            (bool) preg_match('/windows\s*10/', $v) => 'Windows 10',
            (bool) preg_match('/windows\s*(7|8|xp|vista)/', $v) => 'Windows 7',
            (bool) preg_match('/linux|ubuntu|debian|fedora|mint/', $v) => 'Linux',
            default => 'Windows 11',
        };
    }
}
