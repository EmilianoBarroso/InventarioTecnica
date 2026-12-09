<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use Inertia\Testing\AssertableInertia as Pagina;

/** Equipos de red: alta, campos obligatorios (`RedService`) y pantallas sin mantenimiento. */
class EquipoRedTest extends EquipoTestCase
{
    private function datosRed(array $cambios = []): array
    {
        return $cambios + [
            'tipo' => 'red', 'nombre' => 'Router de borde', 'numero_inventario' => 'RTR-1', 'marca' => 'MikroTik',
            'modelo' => 'RB4011', 'ip' => '10.10.254.1', 'area' => 'Guardia', 'sector' => 'Triage',
        ];
    }

    public function test_da_de_alta_un_equipo_de_red(): void
    {
        $this->post('/equipos', ['tipo' => 'red'])->assertSessionHasErrors([
            'nombre' => 'Indicá un nombre para reconocer el equipo de red.', 'marca' => 'Indicá la marca.',
            'modelo' => 'Indicá el modelo.', 'ip' => 'Indicá la IP del equipo.',
        ]);

        $this->post('/equipos', $this->datosRed())->assertSessionHasNoErrors();

        $equipo = Equipo::where('numero_inventario', 'RTR-1')->firstOrFail();
        $this->assertSame(Equipo::RED, $equipo->tipo);
        $this->get("/equipos-de-red/{$equipo->id}")->assertOk()->assertInertia(fn (Pagina $pagina) => $pagina
            ->component('equipos/FichaEquipo')
            ->where('mantenimientos', [])
            ->where('sugerencias', [])
        );
    }

    public function test_no_tiene_historial_de_mantenimiento(): void
    {
        $this->get('/equipos-de-red')->assertOk();
        $this->get('/equipos-de-red/mantenimientos')->assertNotFound();
    }

    public function test_las_direcciones_de_routers_redirigen(): void
    {
        $this->get('/routers')->assertRedirect('/equipos-de-red');
        $this->get('/routers/43')->assertRedirect('/equipos-de-red/43');
    }
}
