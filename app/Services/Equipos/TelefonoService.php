<?php

namespace App\Services\Equipos;

use App\Models\Equipo;
use App\Support\Texto;

/** Los teléfonos fijos: analógicos o IP (solo los IP piden dirección) y el N.º de interno, que no se repite. */
class TelefonoService extends EquipoBase
{
    public function tipo(): string
    {
        return Equipo::TELEFONO;
    }

    public function campos(): array
    {
        return [
            'tipo_telefono' => ['requerido' => true, 'error' => 'Elegí si es analógico o IP.', 'max' => 20, 'opciones' => ['analogico', 'ip']],
            'interno' => ['requerido' => true, 'error' => 'Indicá el número de interno.', 'max' => 20],
            'numero_inventario' => $this->campoInventario(),
            'marca' => $this->campoMarca(false),
            'modelo' => $this->campoModelo(false),
            'ip' => $this->campoIp(['requerido' => true, 'visible' => fn (array $d) => ($d['tipo_telefono'] ?? '') === 'ip']),
        ];
    }

    /** El teléfono no tiene nombre propio: se lo reconoce por su interno. */
    protected function limpiarPropio(array $limpio, array $datos, ?Equipo $actual): array
    {
        $limpio['nombre'] = 'Interno '.$limpio['interno'];

        return $limpio;
    }

    /** Además del N.º de inventario y la IP, el interno no se repite entre los teléfonos de alta. */
    public function erroresUnicos(array $d, ?int $ignorarId = null): array
    {
        $errores = [];
        $interno = Texto::limpio($d['interno'] ?? null);
        if ($interno !== '') {
            $mismo = $this->otrosEquipos($ignorarId)->reject->estaDeBaja()
                ->first(fn ($e) => $e->tipo === Equipo::TELEFONO && Texto::simplificar($e->interno) === Texto::simplificar($interno));
            if ($mismo) {
                $errores['interno'] = "Ese interno ya lo tiene el teléfono N.º {$mismo->numero_inventario}.";
            }
        }

        return $errores + parent::erroresUnicos($d, $ignorarId);
    }
}
