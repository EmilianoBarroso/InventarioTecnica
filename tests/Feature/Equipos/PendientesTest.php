<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\Toner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendientesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['rol' => User::ADMINISTRADOR]));
    }

    private function equipo(string $tipo, array $datos = []): Equipo
    {
        return Equipo::create($datos + [
            'tipo' => $tipo, 'nombre' => 'Equipo', 'numero_inventario' => 'INF-1', 'estado' => Equipo::ALTA,
            'area_id' => Area::firstOrCreate(['nombre' => 'Guardia'])->id,
        ]);
    }

    public function test_ya_no_existe_la_ruta_para_restablecer_los_datos(): void
    {
        $this->post('/restablecer')->assertMethodNotAllowed();
    }

    public function test_un_equipo_del_deposito_no_se_edita(): void
    {
        $pc = $this->equipo(Equipo::PC, ['estado' => Equipo::BAJA]);

        $this->get("/pc/{$pc->id}/editar")->assertRedirect("/pc/{$pc->id}");
        // Con datos válidos, para que lo frene la baja y no la validación.
        $this->put("/equipos/{$pc->id}", [
            'nombre' => 'Otro', 'numero_inventario' => 'INF-1', 'ip' => '10.0.0.5', 'sistema_operativo' => 'Windows 11',
            'clasificacion' => 'pc', 'area' => 'Guardia', 'sector' => 'Triage',
            'componentes' => [
                ['tipo' => 'Procesador', 'nombre' => '', 'marca' => 'Intel', 'modelo' => 'Core i5'],
                ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => '', 'modelo' => '8 GB'],
                ['tipo' => 'Disco', 'nombre' => 'SSD', 'marca' => '', 'modelo' => '480 GB'],
            ],
        ])->assertSessionHasErrors(['general' => 'Ese equipo está en el Depósito: volvelo a dar de alta para editarlo.']);

        $this->assertSame('Equipo', $pc->fresh()->nombre);
    }

    public function test_al_volver_del_deposito_se_puede_cambiar_una_ip_ocupada(): void
    {
        $this->equipo(Equipo::PC, ['numero_inventario' => 'INF-2', 'ip' => '10.0.0.1', 'area_id' => Area::create(['nombre' => 'Sala'])->id]);
        $pc = $this->equipo(Equipo::PC, ['estado' => Equipo::BAJA, 'ip' => '10.0.0.1']);
        $destino = ['area' => 'Guardia', 'sector' => 'Triage'];

        $this->post("/equipos/{$pc->id}/alta", $destino + ['ip' => '10.0.0.1'])->assertSessionHasErrors('ip');
        $this->assertSame(Equipo::BAJA, $pc->fresh()->estado);

        $this->post("/equipos/{$pc->id}/alta", $destino + ['ip' => '10.0.0.9'])->assertSessionHasNoErrors();
        $this->assertSame(Equipo::ALTA, $pc->fresh()->estado);
        $this->assertSame('10.0.0.9', $pc->fresh()->ip);
    }

    public function test_el_motivo_de_reparacion_no_pasa_de_120_caracteres(): void
    {
        $pc = $this->equipo(Equipo::PC);

        $this->post("/equipos/{$pc->id}/reparacion", ['fecha' => now()->toDateString(), 'motivo' => str_repeat('a', 121)])
            ->assertSessionHasErrors(['motivo' => 'Es demasiado largo (máximo 120 caracteres).']);

        $this->assertSame(Equipo::ALTA, $pc->fresh()->estado);
    }

    public function test_la_baja_de_una_impresora_en_el_proveedor_cierra_el_envio(): void
    {
        $impresora = $this->equipo(Equipo::IMPRESORA, ['estado' => Equipo::REPARACION, 'fecha_reparacion' => now()->toDateString()]);
        $envio = Mantenimiento::create([
            'equipo_id' => $impresora->id, 'fecha' => now()->toDateString(), 'tipo' => 'correctivo',
            'descripcion' => 'No imprime', 'tecnico' => 'Ana', 'proveedor' => 'Proveedor',
        ]);

        $this->post("/equipos/{$impresora->id}/baja", ['ubicacion' => 'Estante 1'])->assertSessionHasNoErrors();

        $this->assertSame(now()->toDateString(), $envio->fresh()->fecha_regreso->toDateString());
        $this->assertSame('Se dio de baja sin volver del proveedor.', $envio->fresh()->resultado);
    }

    public function test_un_toner_que_solo_tiene_una_impresora_dada_de_baja_se_puede_eliminar(): void
    {
        $toner = Toner::create(['marca' => 'HP', 'modelo' => '85A', 'cantidad' => 0, 'stock_inicial' => 0, 'minimo' => 0]);
        $impresora = $this->equipo(Equipo::IMPRESORA, ['estado' => Equipo::BAJA, 'toner_id' => $toner->id]);

        $this->delete("/toner/{$toner->id}")->assertSessionHasNoErrors();

        $this->assertModelMissing($toner);
        $this->assertNull($impresora->fresh()->toner_id);
    }
}
