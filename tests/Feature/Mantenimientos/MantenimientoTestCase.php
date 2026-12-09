<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Lo que comparten las pruebas de mantenimiento: sesión iniciada, un técnico (usuario), una PC con sus tres componentes principales y una impresora. */
abstract class MantenimientoTestCase extends TestCase
{
    use RefreshDatabase;

    protected Equipo $pc;

    /** Cambia la sesión a la de un administrador (eliminar es solo suyo). */
    protected function administrador(): User
    {
        $admin = User::factory()->administrador()->create();
        $this->actingAs($admin);

        return $admin;
    }

    /** El técnico que figura en los mantenimientos que se registran (no es quien tiene la sesión). */
    protected User $tecnico;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['name' => 'Sofía Quiroga']));
        $this->tecnico = User::factory()->create(['name' => 'Jorge Pereyra']);
        $this->pc = Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'ip' => '10.0.0.1', 'sistema_operativo' => 'Windows 11',
            'estado' => Equipo::ALTA, 'area_id' => Area::create(['nombre' => 'Guardia'])->id,
        ]);
        // Los tres componentes principales, como en el alta: procesador (marca y modelo), RAM y disco (tipo en nombre, capacidad en modelo).
        $this->pc->componentes()->create(['tipo' => 'Procesador', 'nombre' => '', 'marca' => 'Intel', 'modelo' => 'Core i5-7400', 'orden' => 0]);
        $this->pc->componentes()->create(['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => '', 'modelo' => '8 GB', 'orden' => 1]);
        $this->pc->componentes()->create(['tipo' => 'Disco', 'nombre' => 'HDD', 'marca' => 'WD', 'modelo' => '500 GB', 'orden' => 2]);
    }

    protected function datos(array $cambios = []): array
    {
        return $cambios + [
            'equipo_id' => $this->pc->id, 'tipo_equipo' => 'pc', 'tipo' => 'correctivo',
            'descripcion' => 'Se cambió el disco', 'tecnico_id' => $this->tecnico->id,
        ];
    }

    protected function impresora(): Equipo
    {
        return Equipo::create([
            'tipo' => Equipo::IMPRESORA, 'nombre' => 'Impresora', 'numero_inventario' => 'IMP-1', 'ip' => '10.0.0.9',
            'estado' => Equipo::ALTA, 'area_id' => $this->pc->area_id,
        ]);
    }

    /** La fecha la pone el sistema, así que para registrar un envío «de hace unos días» hay que viajar a ese día. */
    protected function enviarImpresora(Equipo $impresora, string $fecha): void
    {
        $this->travelTo(Carbon::parse($fecha)->setTime(10, 0));
        $this->post('/mantenimientos', [
            'equipo_id' => $impresora->id, 'tipo_equipo' => 'impresora', 'tipo' => 'preventivo',
            'descripcion' => 'Se atasca el papel', 'tecnico_id' => $this->tecnico->id, 'proveedor' => 'Servicio Técnico Cuyo',
        ])->assertSessionHasNoErrors();
        $this->travelBack();
    }
}
