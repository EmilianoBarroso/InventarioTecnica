<?php

namespace Tests\Feature\Usuarios;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\Sector;
use App\Models\TonerCompra;
use App\Models\TonerUtilizacion;
use Carbon\Carbon;
use Tests\Feature\Toner\TonerTestCase;

/** HU-33: eliminar y anular es solo del administrador; el usuario común sigue registrando y editando. */
class PermisosTest extends TonerTestCase
{
    /** Una ruta DELETE por cada cosa que solo puede el administrador, con el registro que la ruta pide. */
    private function rutasDeEliminar(): array
    {
        $area = Area::create(['nombre' => 'Pediatría']);
        $sector = Sector::create(['area_id' => $area->id, 'nombre' => 'Sala 1']);
        $pc = Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'ip' => '10.0.0.1',
            'estado' => Equipo::BAJA, 'area_id' => $area->id,
        ]);
        $mantenimiento = Mantenimiento::create([
            'equipo_id' => $pc->id, 'fecha' => now()->toDateString(), 'tipo' => 'correctivo', 'descripcion' => 'Se cambió el disco',
            'tecnico_id' => $this->usuario->id, 'tecnico' => $this->usuario->name,
        ]);
        $toner = $this->toner(['cantidad' => 0]);
        $impresora = $this->impresora(['toner_id' => $toner->id]);
        $this->post("/toner/{$toner->id}/compras", ['fecha' => Carbon::today()->toDateString(), 'cantidad' => '3', 'precio_unitario' => '94500']);
        $this->post('/toner/instalaciones', ['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '12000', 'fecha' => Carbon::today()->toDateString()]);

        // De lo que depende a lo principal: borrar primero un equipo, un área o un tóner se lleva lo demás.
        return [
            'mantenimiento' => "/mantenimientos/{$mantenimiento->id}",
            'equipo' => "/equipos/{$pc->id}",
            'sector' => "/sectores/{$sector->id}",
            'área' => "/areas/{$area->id}",
            'instalación de tóner' => '/toner/instalaciones/'.TonerUtilizacion::value('id'),
            'compra de tóner' => '/toner/compras/'.TonerCompra::value('id'),
            'modelo de tóner' => "/toner/{$toner->id}",
        ];
    }

    public function test_el_usuario_comun_no_elimina_nada(): void
    {
        foreach ($this->rutasDeEliminar() as $que => $ruta) {
            $this->delete($ruta)->assertForbidden("el usuario común no debería poder eliminar: $que");
        }

        $this->assertDatabaseCount('equipos', 2);
        $this->assertDatabaseCount('areas', 2);
        $this->assertDatabaseCount('mantenimientos', 1);
        $this->assertDatabaseCount('toner', 1);
        $this->assertDatabaseCount('toner_compras', 1);
        $this->assertDatabaseCount('toner_utilizaciones', 1);
    }

    public function test_el_administrador_pasa_el_permiso_en_todas_las_rutas(): void
    {
        $rutas = $this->rutasDeEliminar();
        $this->administrador();

        foreach ($rutas as $que => $ruta) {
            // Redirige (haya borrado o avisado por qué no): ni 403, ni 404, ni error del servidor.
            $this->assertSame(302, $this->delete($ruta)->getStatusCode(), "el administrador debería poder eliminar: $que");
        }
    }

    public function test_el_usuario_comun_sigue_registrando_y_editando(): void
    {
        $toner = $this->toner();

        $this->post("/toner/{$toner->id}/compras", ['fecha' => Carbon::today()->toDateString(), 'cantidad' => '2', 'precio_unitario' => '1000'])
            ->assertSessionHasNoErrors();
        $this->put("/toner/{$toner->id}", ['marca' => 'HP', 'modelo' => 'CF258A', 'minimo' => '2'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('toner_compras', 1);
        $this->assertSame(2, $toner->fresh()->minimo);
    }
}
