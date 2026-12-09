<?php

namespace Tests\Feature\Toner;

use App\Models\Equipo;
use App\Models\TonerUtilizacion;
use Carbon\Carbon;

/** HU-30 (RF-11): rendimiento por unidad, tarjeta «Tóner» de la impresora, historial general y anular. */
class UtilizacionTonerTest extends TonerTestCase
{
    private function instalar(array $datos)
    {
        return $this->post('/toner/instalaciones', $datos + ['fecha' => Carbon::today()->toDateString()]);
    }

    /** Dos instalaciones en la misma impresora: la primera (12.000 → 14.800) queda cerrada, la segunda abierta. */
    private function dosInstalaciones(): array
    {
        $viejo = $this->toner(['modelo' => 'CF258A', 'cantidad' => 1]);
        $nuevo = $this->toner(['modelo' => 'CF283A', 'cantidad' => 1]);
        $impresora = $this->impresora(['toner_id' => $viejo->id]);
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $viejo->id, 'contador' => '12000', 'fecha' => Carbon::today()->subDays(30)->toDateString()]);
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $nuevo->id, 'contador' => '14800']);

        return [$viejo, $nuevo, $impresora];
    }

    public function test_la_ficha_de_la_impresora_trae_su_historial_de_toner(): void
    {
        [, , $impresora] = $this->dosInstalaciones();
        $otra = $this->impresora(['numero_inventario' => 'IMP-0002', 'nombre' => 'Otra']);

        $this->get("/impresoras/{$impresora->id}")->assertInertia(fn ($p) => $p
            ->component('equipos/FichaEquipo')
            ->has('utilizaciones', 2)
            ->where('utilizaciones.0.en_uso', true)
            ->where('utilizaciones.0.toner', 'HP CF283A')
            ->where('utilizaciones.1.paginas', 2800)
            ->has('toners', 2)
            ->has('impresoras', 2)
            ->etc());
        $this->get("/impresoras/{$otra->id}")->assertInertia(fn ($p) => $p->has('utilizaciones', 0)->etc());
        $this->get('/impresoras')->assertInertia(fn ($p) => $p->has('toners', 2)->has('impresoras', 2)->etc());
    }

    public function test_la_pagina_general_trae_todos_los_registros_el_mas_reciente_primero(): void
    {
        $this->dosInstalaciones();
        $otra = $this->impresora(['numero_inventario' => 'IMP-0002', 'nombre' => 'Otra']);
        $this->toner(['modelo' => 'CE505A', 'cantidad' => 1]);
        $this->instalar(['equipo_id' => $otra->id, 'toner_id' => 3, 'contador' => '10']);

        $this->get('/toner/historial')->assertInertia(fn ($p) => $p
            ->component('toner/Historial')
            ->has('utilizaciones', 3)
            ->where('utilizaciones.0.id', 3)
            ->where('utilizaciones.0.toner', 'HP CE505A')
            ->has('toners', 3)
            ->has('impresoras', 2));
    }

    public function test_solo_la_ultima_instalacion_de_cada_impresora_es_anulable(): void
    {
        [$viejo, , $impresora] = $this->dosInstalaciones();

        $this->get("/impresoras/{$impresora->id}")->assertInertia(fn ($p) => $p
            ->where('utilizaciones.0.anulable', true)
            ->where('utilizaciones.1.anulable', false)
            ->etc());
        $this->get("/toner/{$viejo->id}")->assertInertia(fn ($p) => $p->where('utilizaciones.0.anulable', false));
    }

    public function test_anular_devuelve_la_unidad_reabre_la_anterior_y_restaura_el_toner(): void
    {
        [$viejo, $nuevo, $impresora] = $this->dosInstalaciones();
        $this->administrador();
        $ultima = TonerUtilizacion::where('toner_id', $nuevo->id)->firstOrFail();
        $this->assertSame([0, 0], [$viejo->fresh()->cantidad, $nuevo->fresh()->cantidad]);

        $this->delete("/toner/instalaciones/{$ultima->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('toner_utilizaciones', ['id' => $ultima->id]);
        $this->assertSame(1, $nuevo->fresh()->cantidad, 'la unidad vuelve al stock');
        $this->assertSame($viejo->id, $impresora->fresh()->toner_id);
        $reabierto = TonerUtilizacion::where('toner_id', $viejo->id)->firstOrFail();
        $this->assertNull($reabierto->fecha_reemplazo);
        $this->assertNull($reabierto->contador_final);
        $this->assertNull($reabierto->paginas);
        $this->assertSame(1, TonerUtilizacion::whereNull('fecha_reemplazo')->count());
    }

    public function test_anular_es_solo_del_administrador(): void
    {
        [, $nuevo] = $this->dosInstalaciones();
        $ultima = TonerUtilizacion::where('toner_id', $nuevo->id)->firstOrFail();

        $this->delete("/toner/instalaciones/{$ultima->id}")->assertForbidden();

        $this->assertDatabaseHas('toner_utilizaciones', ['id' => $ultima->id]);
        $this->assertSame(0, $nuevo->fresh()->cantidad);
    }

    public function test_no_se_anula_una_instalacion_que_no_es_la_ultima(): void
    {
        [$viejo, , $impresora] = $this->dosInstalaciones();
        $this->administrador();
        $primera = TonerUtilizacion::where('toner_id', $viejo->id)->firstOrFail();

        $this->delete("/toner/instalaciones/{$primera->id}")
            ->assertSessionHasErrors(['general' => 'Solo se puede anular la última instalación de la impresora.']);

        $this->assertDatabaseHas('toner_utilizaciones', ['id' => $primera->id]);
        $this->assertSame($primera->fresh()->paginas, 2800);
        $this->assertNotSame($viejo->id, $impresora->fresh()->toner_id);
    }

    public function test_anular_la_primera_instalacion_deja_a_la_impresora_con_su_toner_de_antes(): void
    {
        $toner = $this->toner(['cantidad' => 1]);
        $impresora = $this->impresora();
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '10']);
        $this->administrador();

        $this->delete('/toner/instalaciones/'.TonerUtilizacion::value('id'))->assertSessionHasNoErrors();

        $this->assertNull($impresora->fresh()->toner_id);
        $this->assertSame(1, $toner->fresh()->cantidad);
        $this->assertDatabaseCount('toner_utilizaciones', 0);
    }

    public function test_eliminar_la_impresora_deja_el_registro_con_su_nombre(): void
    {
        $toner = $this->toner(['cantidad' => 1]);
        $impresora = $this->impresora();
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '10']);
        $this->post("/equipos/{$impresora->id}/baja", ['ubicacion' => 'Estante 1']);
        $this->administrador();

        $this->delete("/equipos/{$impresora->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('equipos', ['id' => $impresora->id]);
        $registro = TonerUtilizacion::firstOrFail();
        $this->assertNull($registro->equipo_id);
        $this->assertSame('IMP-0001 · Multifunción', $registro->impresora);
        $this->assertSame(0, $toner->fresh()->cantidad, 'el stock no cambia');
        // Y un registro sin impresora ya no se puede anular.
        $this->delete("/toner/instalaciones/{$registro->id}")
            ->assertSessionHasErrors(['general' => 'No se puede anular: la impresora ya no existe.']);
    }

    public function test_la_ficha_de_una_impresora_en_reparacion_no_ofrece_cambiar_el_toner(): void
    {
        $this->toner();
        $enReparacion = $this->impresora(['estado' => Equipo::REPARACION]);

        $this->get("/impresoras/{$enReparacion->id}")->assertInertia(fn ($p) => $p->has('impresoras', 0)->etc());
    }
}
