<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;

/** Teléfonos: IP solo en los teléfonos IP, nombre «Interno X» e interno sin repetir (`TelefonoService`). */
class TelefonoTest extends EquipoTestCase
{
    public function test_el_telefono_ip_pide_ip_y_el_analogico_no(): void
    {
        $base = ['tipo' => 'telefono', 'interno' => '2201', 'numero_inventario' => 'TEL-1', 'area' => 'Guardia', 'sector' => 'Triage'];

        $this->post('/equipos', $base + ['tipo_telefono' => 'ip'])->assertSessionHasErrors(['ip']);
        $this->post('/equipos', $base + ['tipo_telefono' => 'analogico', 'ip' => '10.1.1.1'])->assertSessionHasNoErrors();

        $telefono = Equipo::where('numero_inventario', 'TEL-1')->first();
        $this->assertSame('Interno 2201', $telefono->nombre);
        $this->assertNull($telefono->ip, 'un teléfono analógico no guarda IP');
        $this->post('/equipos', $base + ['numero_inventario' => 'TEL-2', 'tipo_telefono' => 'analogico'])
            ->assertSessionHasErrors(['interno' => 'Ese interno ya lo tiene el teléfono N.º TEL-1.']);
    }
}
