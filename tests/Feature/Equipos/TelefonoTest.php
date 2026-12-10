<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;

/** Teléfonos: todos los datos obligatorios, nombre «Interno X» e interno sin repetir (`TelefonoService`). */
class TelefonoTest extends EquipoTestCase
{
    private function datos(array $cambios = []): array
    {
        return $this->conUbicacion($cambios + [
            'tipo' => 'telefono', 'interno' => '2201', 'numero_inventario' => 'TEL-1', 'marca' => 'Yealink',
            'modelo' => 'T31P', 'ip' => '10.1.1.1', 'area' => 'Guardia', 'sector' => 'Triage',
        ]);
    }

    public function test_todos_los_datos_son_obligatorios(): void
    {
        $this->post('/equipos', ['tipo' => 'telefono'])->assertSessionHasErrors([
            'interno' => 'Indicá el número de interno.',
            'numero_inventario' => 'Indicá el número de inventario.',
            'marca' => 'Indicá la marca.',
            'modelo' => 'Indicá el modelo.',
            'ip' => 'Indicá la IP del equipo.',
            'area', 'sector',
        ]);

        $this->assertDatabaseCount('equipos', 0);
    }

    public function test_se_guarda_con_su_ip_y_se_nombra_por_el_interno(): void
    {
        $this->post('/equipos', $this->datos())->assertSessionHasNoErrors();

        $telefono = Equipo::where('numero_inventario', 'TEL-1')->first();
        $this->assertSame('Interno 2201', $telefono->nombre);
        $this->assertSame('10.1.1.1', $telefono->ip);
    }

    public function test_la_ip_no_se_repite_entre_ningun_equipo(): void
    {
        $this->equipo(['ip' => '10.1.1.1']);

        $this->post('/equipos', $this->datos())->assertSessionHasErrors(['ip']);
    }

    public function test_el_interno_no_se_repite_entre_los_telefonos_de_alta(): void
    {
        $this->post('/equipos', $this->datos())->assertSessionHasNoErrors();
        $otro = $this->datos(['numero_inventario' => 'TEL-2', 'ip' => '10.1.1.2']);

        $this->post('/equipos', $otro)->assertSessionHasErrors(['interno' => 'Ese interno ya lo tiene el teléfono N.º TEL-1.']);

        Equipo::where('numero_inventario', 'TEL-1')->update(['estado' => Equipo::BAJA]);
        $this->post('/equipos', $otro)->assertSessionHasNoErrors();
    }
}
