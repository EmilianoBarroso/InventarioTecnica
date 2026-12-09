<?php

namespace Tests\Feature\Toner;

use App\Models\Equipo;
use App\Models\TonerCompra;
use App\Models\TonerUtilizacion;
use Illuminate\Support\Carbon;

/** HU-29: el stock sale de los movimientos (stock inicial + compras − instalaciones). */
class StockTonerTest extends TonerTestCase
{
    private function comprar($toner, array $cambios = [])
    {
        return $this->post("/toner/{$toner->id}/compras", $cambios + [
            'fecha' => Carbon::today()->toDateString(), 'cantidad' => '3', 'precio_unitario' => '94500',
        ]);
    }

    private function instalar(array $datos)
    {
        return $this->post('/toner/instalaciones', $datos + ['fecha' => Carbon::today()->toDateString()]);
    }

    public function test_una_compra_suma_al_stock_y_guarda_el_precio(): void
    {
        $toner = $this->toner(['cantidad' => 2]);

        $this->comprar($toner, ['precio_unitario' => '94500,50'])->assertSessionHasNoErrors();

        $this->assertSame(5, $toner->fresh()->cantidad);
        $this->assertSame(2, $toner->fresh()->stock_inicial);
        $compra = TonerCompra::firstOrFail();
        $this->assertSame('94500.50', $compra->precio_unitario);
        $this->assertSame($this->usuario->name, $compra->usuario);
    }

    public function test_la_compra_valida_fecha_cantidad_y_precio(): void
    {
        $toner = $this->toner();

        $this->comprar($toner, ['fecha' => Carbon::tomorrow()->toDateString(), 'cantidad' => '0', 'precio_unitario' => ''])
            ->assertSessionHasErrors([
                'fecha' => 'La fecha no puede ser futura.',
                'cantidad' => 'Indicá cuántas unidades, un número entero de 1 o más.',
                'precio_unitario' => 'Indicá el precio unitario.',
            ]);
        $this->comprar($toner, ['precio_unitario' => '0'])
            ->assertSessionHasErrors(['precio_unitario' => 'El precio tiene que ser un número mayor a 0, con hasta 2 decimales.']);
        $this->comprar($toner, ['fecha' => '2026-02-31'])->assertSessionHasErrors(['fecha' => 'Indicá una fecha válida.']);

        $this->assertDatabaseCount('toner_compras', 0);
        $this->assertSame(2, $toner->fresh()->cantidad);
    }

    public function test_instalar_baja_el_stock_y_la_impresora_pasa_a_usar_ese_toner(): void
    {
        $toner = $this->toner(['cantidad' => 2]);
        $impresora = $this->impresora();

        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '1200'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $toner->fresh()->cantidad);
        $this->assertSame($toner->id, $impresora->fresh()->toner_id);
        $this->assertDatabaseHas('toner_utilizaciones', [
            'toner_id' => $toner->id, 'equipo_id' => $impresora->id, 'impresora' => 'IMP-0001 · Multifunción',
            'contador_inicial' => 1200, 'fecha_reemplazo' => null, 'usuario' => $this->usuario->name,
        ]);
    }

    public function test_al_reemplazar_se_cierra_el_registro_anterior_con_sus_paginas(): void
    {
        $viejo = $this->toner(['modelo' => 'CF258A', 'cantidad' => 1]);
        $nuevo = $this->toner(['modelo' => 'CF283A', 'cantidad' => 1]);
        $impresora = $this->impresora();
        $hace = Carbon::today()->subDays(30)->toDateString();
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $viejo->id, 'contador' => '12000', 'fecha' => $hace]);

        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $nuevo->id, 'contador' => '14800'])
            ->assertSessionHasNoErrors();

        $cerrado = TonerUtilizacion::where('toner_id', $viejo->id)->firstOrFail();
        $this->assertSame(Carbon::today()->toDateString(), $cerrado->fecha_reemplazo->toDateString());
        $this->assertSame([14800, 2800], [$cerrado->contador_final, $cerrado->paginas]);
        $this->assertSame(1, TonerUtilizacion::whereNull('fecha_reemplazo')->count(), 'queda un solo registro abierto');
        $this->assertSame($nuevo->id, $impresora->fresh()->toner_id, 'pasa a usar el nuevo');
        $this->assertSame($viejo->id, TonerUtilizacion::where('toner_id', $nuevo->id)->value('toner_anterior_id'));
        $this->assertSame([0, 0], [$viejo->fresh()->cantidad, $nuevo->fresh()->cantidad]);
    }

    public function test_con_el_contador_menor_se_piden_las_paginas_del_informe(): void
    {
        $toner = $this->toner(['cantidad' => 2]);
        $impresora = $this->impresora();
        $hace = Carbon::today()->subDays(10)->toDateString();
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '12000', 'fecha' => $hace]);
        $datos = ['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '300'];

        $this->instalar($datos)->assertSessionHasErrors([
            'paginas' => 'El contador es menor que el de la instalación (12.000): indicá cuántas páginas imprimió según el informe.',
        ]);
        $this->assertSame(1, $toner->fresh()->cantidad, 'no se consumió nada');

        $this->instalar($datos + ['paginas' => '2750'])->assertSessionHasNoErrors();
        $this->assertSame(2750, TonerUtilizacion::whereNotNull('fecha_reemplazo')->value('paginas'));
    }

    public function test_la_instalacion_valida_impresora_stock_contador_y_fecha(): void
    {
        $sinStock = $this->toner(['cantidad' => 0]);
        $impresora = $this->impresora();

        $this->instalar(['equipo_id' => '', 'toner_id' => '', 'contador' => ''])->assertSessionHasErrors([
            'equipo_id' => 'Elegí la impresora.', 'toner_id' => 'Elegí el tóner.', 'contador' => 'Indicá el contador de páginas.',
        ]);
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $sinStock->id, 'contador' => '10'])
            ->assertSessionHasErrors(['toner_id' => 'No queda stock de HP CF258A. Registrá una compra primero.']);

        $conStock = $this->toner(['modelo' => 'CF283A', 'cantidad' => 3]);
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $conStock->id, 'contador' => '-4'])
            ->assertSessionHasErrors(['contador' => 'El contador tiene que ser un número entero, 0 o más.']);
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $conStock->id, 'contador' => '10', 'fecha' => Carbon::tomorrow()->toDateString()])
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser futura.']);

        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $conStock->id, 'contador' => '10']);
        $anterior = Carbon::today()->subDay()->toDateString();
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $conStock->id, 'contador' => '20', 'fecha' => $anterior])
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser anterior a la instalación del tóner actual ('.Carbon::today()->format('d/m/Y').').']);

        $this->assertDatabaseCount('toner_utilizaciones', 1);
        $this->assertSame(2, $conStock->fresh()->cantidad);
    }

    public function test_no_se_instala_en_una_impresora_del_deposito_ni_en_reparacion(): void
    {
        $toner = $this->toner();
        $baja = $this->impresora(['estado' => Equipo::BAJA]);
        $reparacion = $this->impresora(['numero_inventario' => 'IMP-0002', 'estado' => Equipo::REPARACION]);
        $pc = $this->impresora(['numero_inventario' => 'INF-0009', 'tipo' => Equipo::PC]);

        $this->instalar(['equipo_id' => $baja->id, 'toner_id' => $toner->id, 'contador' => '1'])
            ->assertSessionHasErrors(['equipo_id' => 'Esa impresora está en el Depósito.']);
        $this->instalar(['equipo_id' => $reparacion->id, 'toner_id' => $toner->id, 'contador' => '1'])
            ->assertSessionHasErrors(['equipo_id' => 'Está en reparación: instalá el tóner cuando vuelva.']);
        $this->instalar(['equipo_id' => $pc->id, 'toner_id' => $toner->id, 'contador' => '1'])
            ->assertSessionHasErrors(['equipo_id' => 'Elegí la impresora.']);
        $this->assertSame(2, $toner->fresh()->cantidad);
    }

    public function test_el_stock_es_inicial_mas_compras_menos_instalaciones(): void
    {
        $toner = $this->toner(['cantidad' => 4]);
        $impresora = $this->impresora();
        $this->comprar($toner, ['cantidad' => '6']);
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '0']);
        $toner->update(['cantidad' => 999]); // un valor guardado que no coincide: se recalcula, no se suma

        $this->comprar($toner, ['cantidad' => '1']);

        $this->assertSame(4 + 6 + 1 - 1, $toner->fresh()->cantidad);
    }

    public function test_editar_no_toca_el_stock_y_el_stock_inicial_solo_sin_movimientos(): void
    {
        $toner = $this->toner(['cantidad' => 2]);

        $this->put("/toner/{$toner->id}", ['marca' => 'HP', 'modelo' => 'CF258A', 'cantidad' => '5', 'minimo' => '3'])
            ->assertSessionHasNoErrors();
        $this->assertSame([5, 5, 3], [$toner->fresh()->stock_inicial, $toner->fresh()->cantidad, $toner->fresh()->minimo]);

        $this->comprar($toner);
        $this->put("/toner/{$toner->id}", ['marca' => 'HP', 'modelo' => 'CF258A-X', 'minimo' => '2'])->assertSessionHasNoErrors();
        $this->put("/toner/{$toner->id}", ['marca' => 'HP', 'modelo' => 'CF258A-X', 'cantidad' => '50', 'minimo' => '2']);
        $this->assertSame([5, 8, 2, 'CF258A-X'], [
            $toner->fresh()->stock_inicial, $toner->fresh()->cantidad, $toner->fresh()->minimo, $toner->fresh()->modelo,
        ]);
    }

    public function test_eliminar_una_compra_es_solo_del_administrador_y_no_deja_el_stock_negativo(): void
    {
        $toner = $this->toner(['cantidad' => 0]);
        $this->comprar($toner, ['cantidad' => '2']);
        $compra = TonerCompra::firstOrFail();

        $this->delete("/toner/compras/{$compra->id}")->assertForbidden();

        $this->administrador();
        $impresora = $this->impresora();
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '0']);
        $this->delete("/toner/compras/{$compra->id}")->assertSessionHasErrors(['general' => 'No se puede eliminar: el stock quedaría en −1.']);
        $this->assertDatabaseCount('toner_compras', 1);

        $otra = $this->toner(['modelo' => 'CF283A', 'cantidad' => 0]);
        $this->comprar($otra, ['cantidad' => '2']);
        $this->delete('/toner/compras/'.TonerCompra::where('toner_id', $otra->id)->value('id'))->assertSessionHasNoErrors();
        $this->assertSame(0, $otra->fresh()->cantidad);
    }

    public function test_un_modelo_con_movimientos_no_se_elimina(): void
    {
        $toner = $this->toner(['cantidad' => 0]);
        $this->comprar($toner);
        $this->administrador();

        $this->delete("/toner/{$toner->id}")->assertSessionHasErrors(['general' => 'No se puede eliminar «HP CF258A»: tiene compras o instalaciones registradas.']);
        $this->assertDatabaseCount('toner', 1);
    }

    public function test_la_pantalla_manda_el_resumen_y_las_impresoras_de_alta(): void
    {
        $toner = $this->toner(['cantidad' => 0]);
        $impresora = $this->impresora(['toner_id' => $toner->id]);
        $this->impresora(['numero_inventario' => 'IMP-0002', 'estado' => Equipo::BAJA]);
        $this->comprar($toner, ['cantidad' => '4', 'precio_unitario' => '100']);
        $this->instalar(['equipo_id' => $impresora->id, 'toner_id' => $toner->id, 'contador' => '50']);

        $this->get('/toner')->assertInertia(fn ($p) => $p
            ->component('Toner')
            ->where('toners.0.cantidad', 3)
            ->where('toners.0.compradas', 4)
            ->where('toners.0.consumidas', 1)
            ->where('toners.0.ultimo_precio', 100)
            ->has('impresoras', 1)
            ->where('impresoras.0.instalado.contador', 50)
            ->where('cantidadImpresoras', 1));
        $this->get("/toner/{$toner->id}")->assertInertia(fn ($p) => $p
            ->component('toner/FichaToner')
            ->has('compras', 1)
            ->has('utilizaciones', 1)
            ->where('utilizaciones.0.en_uso', true));
        $this->get('/impresoras')->assertInertia(fn ($p) => $p->where('cantidadToner', 1)->etc());
        $this->get('/toner/9999')->assertNotFound();
    }
}
