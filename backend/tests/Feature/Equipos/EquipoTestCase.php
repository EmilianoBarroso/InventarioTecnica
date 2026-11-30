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

    protected function equipo(array $datos = []): Equipo
    {
        // El área «Guardia» se crea solo si no se pasa otra.
        $datos['area_id'] ??= Area::firstOrCreate(['nombre' => 'Guardia'])->id;

        return Equipo::create($datos + [
            'tipo' => Equipo::PC, 'nombre' => 'PC de prueba', 'numero_inventario' => 'INF-0001', 'ip' => '10.0.0.1',
            'version_windows' => 'Windows 11 Pro', 'estado' => Equipo::ALTA,
        ]);
    }

    protected function datosPc(array $cambios = []): array
    {
        return $cambios + [
            'tipo' => 'pc', 'nombre' => 'PC nueva', 'numero_inventario' => 'inf-0002', 'ip' => '10.0.0.2',
            'version_windows' => 'Windows 11 Pro', 'area' => 'Guardia', 'sector' => 'Triage',
            'componentes' => [['tipo' => 'Procesador', 'nombre' => 'Core i5', 'marca' => 'Intel', 'modelo' => '12500']],
        ];
    }
}
