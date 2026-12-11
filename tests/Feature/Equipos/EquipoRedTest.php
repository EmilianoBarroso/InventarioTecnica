<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use Inertia\Testing\AssertableInertia as Pagina;

/** Equipos de red: alta, campos obligatorios (`RedService`) y pantallas sin mantenimiento. */
class EquipoRedTest extends EquipoTestCase
{
    private function datosRed(array $cambios = []): array
    {
        return $this->conUbicacion($cambios + [
            'tipo' => 'red', 'clasificacion' => 'router', 'nombre' => 'Router de borde', 'numero_inventario' => 'RTR-1',
            'marca' => 'MikroTik', 'modelo' => 'RB4011', 'ip' => '10.10.254.1', 'puertos' => '8', 'wifi' => 'si',
            'area' => 'Guardia', 'sector' => 'Triage', 'ubicacion_fisica' => 'Rack principal',
        ]);
    }

    public function test_da_de_alta_un_equipo_de_red(): void
    {
        $this->post('/equipos', ['tipo' => 'red'])->assertSessionHasErrors([
            'nombre' => 'Indicá un nombre para reconocer el equipo de red.', 'marca' => 'Indicá la marca.',
            'ip' => 'Indicá la IP del equipo.',
        ])->assertSessionDoesntHaveErrors('modelo');

        $this->post('/equipos', $this->datosRed())->assertSessionHasNoErrors();

        $equipo = Equipo::where('numero_inventario', 'RTR-1')->firstOrFail();
        $this->assertSame(Equipo::RED, $equipo->tipo);
        $this->get("/equipos-de-red/{$equipo->id}")->assertOk()->assertInertia(fn (Pagina $pagina) => $pagina
            ->component('equipos/FichaEquipo')
            ->where('mantenimientos', [])
            ->where('sugerencias', [])
        );
    }

    public function test_el_modelo_del_equipo_de_red_es_opcional(): void
    {
        $this->post('/equipos', $this->datosRed(['modelo' => '']))->assertSessionHasNoErrors();

        $this->assertNull(Equipo::where('numero_inventario', 'RTR-1')->firstOrFail()->modelo);
    }

    public function test_cada_tipo_de_equipo_pide_sus_campos(): void
    {
        $this->post('/equipos', ['tipo' => 'red'])
            ->assertSessionHasErrors(['clasificacion' => 'Elegí el tipo de equipo.'])
            ->assertSessionDoesntHaveErrors(['puertos', 'wifi', 'ubicacion_fisica']);
        $this->post('/equipos', ['tipo' => 'red', 'clasificacion' => 'modem'])
            ->assertSessionHasErrors(['clasificacion' => 'Elegí el tipo de equipo.']);

        $this->post('/equipos', ['tipo' => 'red', 'clasificacion' => 'router'])->assertSessionHasErrors([
            'nombre' => 'Indicá un nombre para reconocer el router.', 'puertos' => 'Indicá la cantidad de bocas.',
            'wifi' => 'Indicá si tiene Wi-Fi.', 'ubicacion_fisica' => 'Indicá dónde está instalado el router.',
        ]);
        $this->post('/equipos', ['tipo' => 'red', 'clasificacion' => 'switch'])
            ->assertSessionHasErrors([
                'nombre' => 'Indicá un nombre para reconocer el switch.', 'puertos' => 'Indicá la cantidad de bocas.',
            ])
            ->assertSessionDoesntHaveErrors(['wifi', 'ubicacion_fisica']);
        $this->post('/equipos', ['tipo' => 'red', 'clasificacion' => 'access_point'])
            ->assertSessionHasErrors([
                'nombre' => 'Indicá un nombre para reconocer el access point.',
                'ubicacion_fisica' => 'Indicá dónde está instalado el access point.',
            ])
            ->assertSessionDoesntHaveErrors(['puertos', 'wifi']);
    }

    public function test_las_bocas_son_un_entero_de_1_a_999(): void
    {
        foreach (['0', '1000', '2.5', '-4', 'ocho'] as $puertos) {
            $this->post('/equipos', $this->datosRed(['puertos' => $puertos]))
                ->assertSessionHasErrors(['puertos' => 'La cantidad de bocas es un número entero de 1 a 999.']);
        }

        $this->post('/equipos', $this->datosRed(['puertos' => 999]))->assertSessionHasNoErrors();
    }

    public function test_lo_que_no_corresponde_al_tipo_se_guarda_vacio(): void
    {
        $this->post('/equipos', $this->datosRed(['clasificacion' => 'switch']))->assertSessionHasNoErrors();
        $this->post('/equipos', $this->datosRed([
            'clasificacion' => 'access_point', 'numero_inventario' => 'AP-1', 'ip' => '10.10.254.2',
        ]))->assertSessionHasNoErrors();

        $switch = Equipo::where('numero_inventario', 'RTR-1')->firstOrFail();
        $this->assertSame([8, null, null], [$switch->puertos, $switch->wifi, $switch->ubicacion_fisica]);

        $ap = Equipo::where('numero_inventario', 'AP-1')->firstOrFail();
        $this->assertSame([null, null, 'Rack principal'], [$ap->puertos, $ap->wifi, $ap->ubicacion_fisica]);
    }

    public function test_el_tipo_de_equipo_no_se_cambia_al_editar(): void
    {
        $this->post('/equipos', $this->datosRed());
        $equipo = Equipo::where('numero_inventario', 'RTR-1')->firstOrFail();

        $this->put("/equipos/{$equipo->id}", $this->datosRed(['clasificacion' => 'switch', 'wifi' => 'no']))
            ->assertSessionHasNoErrors();

        $equipo->refresh();
        $this->assertSame(Equipo::CLASE_ROUTER, $equipo->clasificacion);
        $this->assertFalse($equipo->wifi);
        $this->get("/equipos-de-red/{$equipo->id}")->assertInertia(fn (Pagina $pagina) => $pagina
            ->where('equipo.clasificacion', 'router')
            ->where('equipo.puertos', '8')
            ->where('equipo.wifi', 'no')
        );
    }

    public function test_la_vuelta_del_deposito_pide_la_ubicacion_fisica_segun_el_tipo(): void
    {
        $destino = $this->conUbicacion(['area' => 'Guardia', 'sector' => 'Triage']);
        $baja = fn (string $clase, string $numero) => $this->equipo([
            'tipo' => Equipo::RED, 'clasificacion' => $clase, 'numero_inventario' => $numero, 'ip' => null,
            'estado' => Equipo::BAJA,
        ]);

        foreach (['router' => 'el router', 'access_point' => 'el access point'] as $clase => $que) {
            $equipo = $baja($clase, "RED-$clase");
            $this->post("/equipos/{$equipo->id}/alta", $destino)
                ->assertSessionHasErrors(['ubicacion_fisica' => "Indicá dónde está instalado $que."]);
            // El intento rechazado no tiene que haber sacado el equipo del Depósito.
            $this->assertTrue($equipo->refresh()->estaDeBaja());
            $this->post("/equipos/{$equipo->id}/alta", $destino + ['ubicacion_fisica' => 'Rack 2'])->assertSessionHasNoErrors();
            $this->assertSame('Rack 2', $equipo->refresh()->ubicacion_fisica);
        }

        $switch = $baja('switch', 'RED-switch');
        $this->post("/equipos/{$switch->id}/alta", $destino)->assertSessionHasNoErrors();
        $this->assertFalse($switch->refresh()->estaDeBaja());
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
