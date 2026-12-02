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

    /**
     * El orden en que se arma el componente en una sola línea («AMD Ryzen 7 5700X», «SSD NVMe 1 TB Kingston»): el de
     * los campos del formulario. Los demás componentes: nombre, marca y modelo.
     */
    public const ORDEN = [
        'Procesador' => ['marca', 'modelo'],
        'Memoria RAM' => ['nombre', 'modelo', 'marca'],
        'Disco' => ['nombre', 'modelo', 'marca'],
    ];

    /** La configuración del principal de ese tipo («procesador», «Procesador»…), o null si no es principal. */
    public static function de(string $tipo): ?array
    {
        $nombre = self::nombre($tipo);

        return $nombre ? self::PRINCIPALES[$nombre] : null;
    }

    /** El nombre canónico del principal («disco» → «Disco»), o null si no es un principal. */
    public static function nombre(string $tipo): ?string
    {
        foreach (array_keys(self::PRINCIPALES) as $nombre) {
            if (Texto::normalizar($nombre) === Texto::normalizar($tipo)) {
                return $nombre;
            }
        }

        return null;
    }

    /** El componente en una sola línea, según su tipo: «Intel Core i5-12500» (procesador), «SSD NVMe 1 TB Kingston» (disco). */
    public static function texto(string $tipo, array $campos): string
    {
        $orden = self::ORDEN[self::nombre($tipo)] ?? ['nombre', 'marca', 'modelo'];

        return collect($orden)->map(fn ($campo) => trim((string) ($campos[$campo] ?? '')))->filter()->implode(' ');
    }
}
