<?php

namespace Tests\Feature\Toner;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Toner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lo que comparten las pruebas de tóner: sesión iniciada, un tóner y una impresora de ejemplo. */
abstract class TonerTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = User::factory()->create();
        $this->actingAs($this->usuario);
    }

    protected function toner(array $datos = []): Toner
    {
        return Toner::create($datos + ['marca' => 'HP', 'modelo' => 'CF258A', 'cantidad' => 2, 'minimo' => 1]);
    }

    protected function impresora(array $datos = []): Equipo
    {
        return Equipo::create($datos + [
            'tipo' => Equipo::IMPRESORA, 'nombre' => 'Multifunción', 'numero_inventario' => 'IMP-0001', 'marca' => 'HP',
            'modelo' => 'M404', 'estado' => Equipo::ALTA, 'area_id' => Area::firstOrCreate(['nombre' => 'Guardia'])->id,
        ]);
    }

    protected function administrador(): User
    {
        $admin = User::factory()->create(['rol' => User::ADMINISTRADOR]);
        $this->actingAs($admin);

        return $admin;
    }
}
