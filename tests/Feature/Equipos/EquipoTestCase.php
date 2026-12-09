<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lo que comparten las pruebas de equipos: sesión iniciada y equipos de ejemplo. */
abstract class EquipoTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    protected function administrador(): User
    {
        $admin = User::factory()->administrador()->create();
        $this->actingAs($admin);

        return $admin;
    }

    protected function equipo(array $datos = []): Equipo
    {
        // El área «Guardia» se crea solo si no se pasa otra.
        $datos['area_id'] ??= Area::firstOrCreate(['nombre' => 'Guardia'])->id;

        return Equipo::create($datos + [
            'tipo' => Equipo::PC, 'nombre' => 'PC de prueba', 'numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1',
            'sistema_operativo' => 'Windows 11', 'estado' => Equipo::ALTA,
        ]);
    }

    protected function datosPc(array $cambios = []): array
    {
        return $cambios + [
            'tipo' => 'pc', 'clasificacion' => 'pc', 'nombre' => 'PC nueva', 'numero_inventario' => 'inf-0002', 'ip' => '10.0.0.2',
            'sistema_operativo' => 'Windows 11', 'area' => 'Guardia', 'sector' => 'Triage',
            'componentes' => [
                ['tipo' => 'Procesador', 'nombre' => '', 'marca' => 'Intel', 'modelo' => 'Core i5-12500'],
                ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => '', 'modelo' => '8 GB'],
                ['tipo' => 'Disco', 'nombre' => 'SSD', 'marca' => '', 'modelo' => '480 GB'],
            ],
        ];
    }
}
