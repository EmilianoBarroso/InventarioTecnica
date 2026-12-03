<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;

/** La migración de la baja al Depósito (HU-17): las bajas que ya existían pasan a ser movimientos. */
class DepositoMigracionTest extends EquipoTestCase
{
    private function migracion()
    {
        return require database_path('migrations/2026_12_03_100000_baja_al_deposito.php');
    }

    public function test_cada_baja_anterior_pasa_a_ser_un_movimiento_sin_ubicacion_ni_usuario(): void
    {
        $this->migracion()->down();
        $baja = $this->equipo([
            'ip' => null, 'estado' => Equipo::BAJA, 'fecha_baja' => '2026-10-05', 'motivo_baja' => 'Donación',
            'observacion_baja' => 'Se donó a la escuela.',
        ]);
        $sinObservacion = $this->equipo([
            'numero_inventario' => 'INF-0002', 'ip' => null, 'estado' => Equipo::BAJA, 'fecha_baja' => '2026-10-06',
            'motivo_baja' => 'Obsolescencia',
        ]);
        $this->equipo(['numero_inventario' => 'INF-0003']);

        $this->migracion()->up();

        $this->assertDatabaseCount('equipo_movimientos', 2);
        $movimiento = $baja->movimientos()->sole();
        $this->assertSame(
            [EquipoMovimiento::BAJA, '2026-10-05', null, 'Motivo: Donación · Se donó a la escuela.', null, 'Sin registrar'],
            [
                $movimiento->tipo, $movimiento->fecha->toDateString(), $movimiento->ubicacion, $movimiento->observaciones,
                $movimiento->user_id, $movimiento->usuario,
            ],
        );
        $this->assertSame('Motivo: Obsolescencia', $sinObservacion->movimientos()->sole()->observaciones);
        $this->assertNull($baja->fresh()->ubicacion_deposito);
    }
}
