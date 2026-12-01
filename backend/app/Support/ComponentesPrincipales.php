<?php

namespace App\Support;

/**
 * Los componentes principales de una PC: siempre tienen que estar y sus campos son obligatorios.
 * Equivale a los `principal: true` de `COMPONENTES_SUGERIDOS` en `resources/js/lib/equipo.js`: si cambia uno, cambia el otro.
 * Se guardan en la tabla `componentes`: `nombre` es el tipo (DDR4, SSD), `modelo` el modelo o la capacidad y `marca` la marca.
 */
class ComponentesPrincipales
{
    /** [tipo => [falta: mensaje si no está, campos: [campo => mensaje si está vacío]]] */
    public const PRINCIPALES = [
        'Procesador' => [
            'falta' => 'Falta el procesador.',
            'campos' => ['marca' => 'Indicá la marca.', 'modelo' => 'Indicá el modelo o la descripción.'],
        ],
        // El tipo (DDR4) y la capacidad (8 GB) se escriben: no hay lista cerrada. La marca es opcional.
        'Memoria RAM' => [
            'falta' => 'Falta la memoria RAM.',
            'campos' => ['nombre' => 'Indicá el tipo de memoria.', 'modelo' => 'Indicá la capacidad.'],
        ],
        // Igual que la RAM: tipo (SSD) y capacidad (480 GB) escritos, marca opcional.
        'Disco' => [
            'falta' => 'Falta el disco.',
            'campos' => ['nombre' => 'Indicá el tipo de disco.', 'modelo' => 'Indicá la capacidad.'],
        ],
    ];

    /** La configuración del principal de ese tipo («procesador», «Procesador»…), o null si no es principal. */
    public static function de(string $tipo): ?array
    {
        foreach (self::PRINCIPALES as $nombre => $config) {
            if (Texto::normalizar($nombre) === Texto::normalizar($tipo)) {
                return $config;
            }
        }

        return null;
    }
}
