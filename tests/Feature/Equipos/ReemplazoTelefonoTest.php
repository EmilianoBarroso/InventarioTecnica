<?php

namespace Tests\Feature\Equipos;

use App\Models\Equipo;
use App\Models\EquipoMovimiento;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * HU-28: «Cambiar teléfono» (el interno es del lugar y lo que se cambia es el aparato), «Corregir asignación» del
 * administrador y el reemplazo para que un sector no quede sin teléfono.
 */
class ReemplazoTelefonoTest extends EquipoTestCase
{
    /** Casi todo se prueba como administrador: es el único que corrige asignaciones. */
    protected function setUp(): void
    {
        parent::setUp();
        $this->administrador();
    }

    private function datos(array $cambios = []): array
    {
        return $this->conUbicacion($cambios + [
            'tipo' => 'telefono', 'interno' => '2201', 'numero_inventario' => 'TEL-0001', 'marca' => 'Panasonic',
            'modelo' => 'KX-T7730', 'ip' => '10.20.1.1', 'area' => 'Guardia', 'sector' => 'Box 1',
        ]);
    }

    private function telefono(int $n = 1, array $cambios = []): Equipo
    {
        $this->post('/equipos', $this->datos($cambios + [
            'interno' => "220$n", 'numero_inventario' => "TEL-000$n", 'ip' => "10.20.1.$n",
        ]))->assertSessionHasNoErrors();

        return Equipo::latest('id')->firstOrFail();
    }

    /** Un teléfono ya guardado en el Depósito (se carga en un sector con otro, así su baja no pide reemplazo). */
    private function enDeposito(): Equipo
    {
        $this->telefono(8, ['area' => 'Archivo', 'sector' => 'Depósito']);
        $telefono = $this->telefono(9, ['area' => 'Archivo', 'sector' => 'Depósito']);
        $this->post("/equipos/{$telefono->id}/baja", ['ubicacion' => 'Estante 5'])->assertSessionHasNoErrors();

        return $telefono->fresh();
    }

    private function nuevo(array $cambios = []): array
    {
        return $cambios + [
            'origen' => 'nuevo', 'marca' => 'Yealink', 'modelo' => 'T31P', 'numero_inventario' => 'tel-0005',
            'ip' => '10.20.1.5', 'interno' => '2201',
        ];
    }

    private function asignar(Equipo $telefono, array $datos = [])
    {
        return $this->post("/equipos/{$telefono->id}/asignacion", $this->conUbicacion($datos + [
            'area' => 'Quirófano', 'sector' => 'Sala 1', 'interno' => '2301',
        ]));
    }

    public function test_cambiar_solo_el_interno_no_pide_reemplazo(): void
    {
        $telefono = $this->telefono();

        $this->asignar($telefono, ['area' => 'Guardia', 'sector' => 'Box 1', 'interno' => '2299', 'descripcion' => 'Pedido del jefe.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['2299', 'Interno 2299'], [$telefono->fresh()->interno, $telefono->fresh()->nombre]);
        $registro = $telefono->movimientos()->first();
        $this->assertSame(
            [EquipoMovimiento::TRASLADO, '2201', '2299', 'Pedido del jefe.', null],
            [$registro->tipo, $registro->interno_anterior, $registro->interno, $registro->observaciones, $registro->relacionado],
        );
    }

    public function test_si_queda_otro_telefono_en_el_sector_no_pide_reemplazo(): void
    {
        $telefono = $this->telefono(1);
        $this->telefono(2);

        $this->asignar($telefono)->assertSessionHasNoErrors();

        $this->assertSame('Quirófano', $telefono->fresh()->area->nombre);
        $this->assertDatabaseCount('equipos', 2);
    }

    public function test_la_asignacion_tiene_que_cambiar_y_el_interno_estar_libre(): void
    {
        $telefono = $this->telefono(1);
        $this->telefono(2);

        $this->asignar($telefono, ['area' => 'guardia', 'sector' => 'box 1', 'interno' => '2201'])
            ->assertSessionHasErrors(['general' => 'Es la misma asignación que tiene ahora.']);
        $this->asignar($telefono, ['interno' => '2202'])
            ->assertSessionHasErrors(['interno' => 'Ese interno ya lo tiene el teléfono N.º TEL-0002.']);
        $this->post("/equipos/{$this->equipo()->id}/asignacion", [])
            ->assertSessionHasErrors(['general' => 'La asignación se cambia solo en los teléfonos.']);
    }

    public function test_el_ultimo_del_sector_exige_el_reemplazo(): void
    {
        $telefono = $this->telefono();
        $aviso = ['reemplazo' => 'Guardia › Box 1 se queda sin teléfono: elegí el que lo reemplaza.'];

        $this->asignar($telefono)->assertSessionHasErrors($aviso);
        $this->post("/equipos/{$telefono->id}/baja", ['ubicacion' => 'Estante 2'])->assertSessionHasErrors($aviso);

        $this->assertFalse($telefono->fresh()->estaDeBaja());
        $this->assertSame('Guardia', $telefono->fresh()->area->nombre);
    }

    public function test_un_reemplazo_nuevo_hereda_el_interno_y_los_dos_historiales_quedan_enlazados(): void
    {
        $telefono = $this->telefono();

        $this->asignar($telefono, ['reemplazo' => $this->nuevo()])->assertSessionHasNoErrors();

        $nuevo = Equipo::where('numero_inventario', 'TEL-0005')->firstOrFail();
        $this->assertSame(['2201', 'Guardia', 'Box 1', Equipo::ALTA], [$nuevo->interno, $nuevo->area->nombre, $nuevo->sector->nombre, $nuevo->estado]);
        $ingreso = $nuevo->movimientos()->sole();
        $this->assertSame(
            [EquipoMovimiento::INGRESO, $telefono->id, 'Interno 2301 · TEL-0001'],
            [$ingreso->tipo, $ingreso->relacionado_id, $ingreso->relacionado],
        );
        $cambio = $telefono->movimientos()->first();
        $this->assertSame([$nuevo->id, 'Interno 2201 · TEL-0005'], [$cambio->relacionado_id, $cambio->relacionado]);
    }

    public function test_un_reemplazo_del_deposito_puede_llevar_otro_interno(): void
    {
        $telefono = $this->telefono();
        $guardado = $this->enDeposito();

        $this->asignar($telefono, ['interno' => '2201', 'reemplazo' => ['origen' => 'deposito', 'equipo_id' => $guardado->id, 'interno' => '2250']])
            ->assertSessionHasNoErrors();

        $guardado->refresh();
        $this->assertSame(['2250', 'Guardia', 'Box 1', Equipo::ALTA, null], [$guardado->interno, $guardado->area->nombre, $guardado->sector->nombre, $guardado->estado, $guardado->ubicacion_deposito]);
        $vuelta = $guardado->movimientos()->first();
        $this->assertSame([EquipoMovimiento::ALTA, 'Interno 2201 · TEL-0001'], [$vuelta->tipo, $vuelta->relacionado]);
    }

    public function test_los_conflictos_del_reemplazo_no_guardan_nada(): void
    {
        $telefono = $this->telefono(1);
        $this->telefono(2, ['area' => 'Farmacia', 'sector' => 'Dispensa']);

        $this->asignar($telefono, ['interno' => '2201', 'reemplazo' => $this->nuevo()])
            ->assertSessionHasErrors(['interno' => 'El interno 2201 pasa al reemplazo: indicá otro para este teléfono.']);
        $this->asignar($telefono, ['reemplazo' => $this->nuevo(['interno' => '2202', 'ip' => '10.20.1.1', 'marca' => ''])])
            ->assertSessionHasErrors([
                'reemplazo.interno' => 'Ese interno ya lo tiene el teléfono N.º TEL-0002.',
                'reemplazo.ip' => 'Esa IP ya la usa «Interno 2201» (TEL-0001).',
                'reemplazo.marca' => 'Indicá la marca.',
            ]);
        $this->asignar($telefono, ['reemplazo' => ['origen' => 'deposito', 'equipo_id' => '', 'interno' => '2201']])
            ->assertSessionHasErrors(['reemplazo.equipo_id' => 'Elegí el teléfono del Depósito.']);

        $this->assertDatabaseCount('equipos', 2);
        $this->assertDatabaseCount('equipo_movimientos', 2);
    }

    public function test_la_baja_con_reemplazo_libera_el_interno_y_la_ip(): void
    {
        $telefono = $this->telefono();

        $this->post("/equipos/{$telefono->id}/baja", ['ubicacion' => 'Estante 2', 'reemplazo' => $this->nuevo(['ip' => '10.20.1.1'])])
            ->assertSessionHasNoErrors();

        $nuevo = Equipo::where('numero_inventario', 'TEL-0005')->firstOrFail();
        $this->assertSame(['2201', '10.20.1.1'], [$nuevo->interno, $nuevo->ip]);
        $this->assertTrue($telefono->fresh()->estaDeBaja());
        $baja = $telefono->movimientos()->first();
        $this->assertSame([EquipoMovimiento::BAJA, 'Interno 2201 · TEL-0005'], [$baja->tipo, $baja->relacionado]);
    }

    private function comoUsuario(): void
    {
        $this->actingAs(User::factory()->create());
    }

    public function test_el_usuario_cambia_el_telefono_y_el_que_entra_toma_el_interno(): void
    {
        $telefono = $this->telefono(1);
        $this->telefono(2);
        $this->comoUsuario();

        // Aunque el sector tenga otro teléfono, y aunque llegue otro interno.
        $this->post("/equipos/{$telefono->id}/reemplazo", ['ubicacion' => 'Estante 2', 'reemplazo' => $this->nuevo(['interno' => '9999'])])
            ->assertSessionHasNoErrors();

        $nuevo = Equipo::where('numero_inventario', 'TEL-0005')->firstOrFail();
        $this->assertSame(['2201', 'Guardia', 'Box 1', Equipo::ALTA], [$nuevo->interno, $nuevo->area->nombre, $nuevo->sector->nombre, $nuevo->estado]);
        $telefono->refresh();
        $this->assertSame([true, 'Estante 2'], [$telefono->estaDeBaja(), $telefono->ubicacion_deposito]);
        $this->assertSame('Interno 2201 · TEL-0005', $telefono->movimientos()->first()->relacionado);
    }

    public function test_para_mudar_un_telefono_se_cambia_en_los_dos_lugares(): void
    {
        $guardia = $this->telefono(1);
        $farmacia = $this->telefono(2, ['area' => 'Farmacia', 'sector' => 'Dispensa']);
        $this->comoUsuario();

        $this->post("/equipos/{$guardia->id}/reemplazo", ['ubicacion' => 'Estante 1', 'reemplazo' => $this->nuevo()])
            ->assertSessionHasNoErrors();
        $this->post("/equipos/{$farmacia->id}/reemplazo", [
            'ubicacion' => 'Estante 1', 'reemplazo' => ['origen' => 'deposito', 'equipo_id' => $guardia->id],
        ])->assertSessionHasNoErrors();

        $guardia->refresh();
        $this->assertSame(['2202', 'Farmacia', Equipo::ALTA], [$guardia->interno, $guardia->area->nombre, $guardia->estado]);
        $this->assertSame('2201', Equipo::where('numero_inventario', 'TEL-0005')->firstOrFail()->interno);
        $this->assertTrue($farmacia->fresh()->estaDeBaja());
    }

    public function test_cambiar_telefono_pide_el_que_entra_y_donde_queda_el_que_sale(): void
    {
        $telefono = $this->telefono(1);
        $this->comoUsuario();

        $this->post("/equipos/{$telefono->id}/reemplazo", [])->assertSessionHasErrors([
            'reemplazo' => 'Elegí el teléfono que entra.',
            'ubicacion' => 'Indicá la ubicación física dentro del Depósito.',
        ]);
        $this->post("/equipos/{$this->equipo()->id}/reemplazo", [])
            ->assertSessionHasErrors(['general' => 'El cambio de aparato es solo de teléfonos.']);

        $this->assertFalse($telefono->fresh()->estaDeBaja());
    }

    public function test_solo_el_administrador_corrige_la_asignacion_y_el_visor_no_cambia_telefonos(): void
    {
        $telefono = $this->telefono(1);

        $this->comoUsuario();
        $this->asignar($telefono, ['interno' => '2299'])->assertForbidden();

        $this->actingAs(User::factory()->create(['rol' => User::VISOR]));
        $this->post("/equipos/{$telefono->id}/reemplazo", ['ubicacion' => 'Estante 1', 'reemplazo' => $this->nuevo()])
            ->assertForbidden();

        $this->assertSame('2201', $telefono->fresh()->interno);
        $this->assertDatabaseCount('equipos', 1);
    }

    public function test_editar_no_cambia_la_asignacion(): void
    {
        $telefono = $this->telefono();

        $this->put("/equipos/{$telefono->id}", $this->datos(['interno' => '2299', 'area' => 'Quirófano', 'sector' => '']))
            ->assertSessionHasNoErrors();

        $telefono->refresh();
        $this->assertSame(['2201', 'Interno 2201', 'Guardia', 'Box 1'], [$telefono->interno, $telefono->nombre, $telefono->area->nombre, $telefono->sector->nombre]);
        $this->assertDatabaseCount('equipo_movimientos', 1);
    }

    public function test_al_volver_del_deposito_se_indica_el_interno(): void
    {
        $guardado = $this->enDeposito();
        $this->telefono(1);

        $this->post("/equipos/{$guardado->id}/alta", ['area' => 'Guardia', 'sector' => 'Box 1', 'interno' => '2201'])
            ->assertSessionHasErrors(['interno' => 'Ese interno ya lo tiene el teléfono N.º TEL-0001: indicá otro.']);
        $this->post("/equipos/{$guardado->id}/alta", ['area' => 'Guardia', 'sector' => 'Box 1', 'interno' => '2240'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['2240', 'Interno 2240'], [$guardado->fresh()->interno, $guardado->fresh()->nombre]);
        $this->assertSame('2240', $guardado->movimientos()->first()->interno);
    }

    public function test_la_lista_y_la_ficha_reciben_los_telefonos_para_el_reemplazo(): void
    {
        $this->enDeposito();
        $telefono = $this->telefono();

        foreach (['/telefonos', "/telefonos/{$telefono->id}"] as $ruta) {
            $this->get($ruta)->assertInertia(fn (Assert $page) => $page->has('telefonos', 3)->has('ubicaciones', 2));
        }
    }
}
