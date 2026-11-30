<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;

/** Routers: alta y campos obligatorios (`RouterService`). */
class RouterTest extends EquipoTestCase
{
    public function test_da_de_alta_un_router(): void
    {
        $this->post('/equipos', ['tipo' => 'router'])->assertSessionHasErrors([
            'nombre' => 'Indicá un nombre para reconocer el router.', 'marca' => 'Indicá la marca.', 'modelo' => 'Indicá el modelo.',
            'ip' => 'Indicá la IP del equipo.',
        ]);

        $this->post('/equipos', [
            'tipo' => 'router', 'nombre' => 'Router de borde', 'numero_inventario' => 'RTR-1', 'marca' => 'MikroTik',
            'modelo' => 'RB4011', 'ip' => '10.10.254.1', 'area' => 'Guardia', 'sector' => 'Triage',
        ])->assertSessionHasNoErrors();

        $this->assertSame(Equipo::ROUTER, Equipo::where('numero_inventario', 'RTR-1')->value('tipo'));
    }
}
