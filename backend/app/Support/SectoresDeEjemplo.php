<?php

namespace App\Support;

/**
 * Sectores de ejemplo de cada área (ficticios). Los usan los datos de ejemplo y la migración que agregó los sectores
 * (a cada área ya cargada le crea los suyos y a cada equipo le asigna uno de su área).
 */
class SectoresDeEjemplo
{
    public const POR_AREA = [
        'Administración' => ['Compras', 'Contaduría', 'Facturación', 'Recursos humanos'],
        'Admisión' => ['Mesa de entradas', 'Turnos', 'Ventanilla 1', 'Ventanilla 2'],
        'Archivo' => ['Depósito', 'Historias clínicas'],
        'Aula de docencia' => ['Aula 1', 'Aula 2', 'Sala de profesores'],
        'Consultorios externos' => ['Consultorio 3', 'Consultorio 5', 'Consultorio 7', 'Sala de espera'],
        'Diagnóstico por imágenes' => ['Ecografía', 'Informes', 'Rayos X', 'Tomografía'],
        'Farmacia' => ['Atención al público', 'Depósito', 'Dispensa'],
        'Guardia' => ['Admisión', 'Box 1', 'Box 2', 'Enfermería', 'Triage'],
        'Hemoterapia' => ['Banco de sangre', 'Extracciones'],
        'Informática' => ['Oficina', 'Servidores', 'Soporte'],
        'Internación 2.º piso' => ['Enfermería', 'Habitaciones', 'Office médico'],
        'Internación 3.er piso' => ['Enfermería', 'Habitaciones', 'Office médico'],
        'Laboratorio' => ['Hematología', 'Microbiología', 'Química', 'Recepción de muestras'],
        'Quirófano' => ['Esterilización', 'Quirófano 1', 'Quirófano 2', 'Recuperación'],
    ];

    /** Para las áreas que no están en la lista (por ejemplo, las que agregó el usuario). */
    public const GENERICOS = ['Oficina', 'Pasillo', 'Secretaría'];

    /** Los sectores de ejemplo de un área (sin importar mayúsculas ni tildes). */
    public static function de(string $area): array
    {
        foreach (self::POR_AREA as $nombre => $sectores) {
            if (Texto::normalizar($nombre) === Texto::normalizar($area)) {
                return $sectores;
            }
        }

        return self::GENERICOS;
    }

    /**
     * Un sector del área para un equipo de ejemplo: si el nombre del equipo lo menciona («PC de triage»), ese;
     * si no, uno de la lista según `$n` (así los datos de ejemplo salen siempre iguales).
     */
    public static function elegir(string $area, string $equipo, int $n): string
    {
        $sectores = self::de($area);
        foreach ($sectores as $sector) {
            if (str_contains(Texto::normalizar($equipo), Texto::normalizar($sector))) {
                return $sector;
            }
        }

        return $sectores[$n % count($sectores)];
    }
}
