<?php

namespace Tests\Feature\Equipos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\User;
use App\Services\Equipos\UbicacionService;
use App\Support\Texto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lo que comparten las pruebas de equipos: sesión iniciada (usuario común) y equipos de ejemplo.
 * El usuario común solo elige áreas y sectores que existen: los datos de prueba los crean antes con `conUbicacion()`.
 */
abstract class EquipoTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    /**
     * Un área con sus sectores, como si el administrador los hubiera agregado con «Área nueva». Si ya están (sin
     * importar mayúsculas ni tildes), se usan los existentes.
     */
    protected function ubicacion(string $area, string ...$sectores): Area
    {
        $ubicaciones = app(UbicacionService::class);
        $creada = $ubicaciones->area($area);
        foreach ($sectores as $sector) {
            $ubicaciones->sector($creada, $sector);
        }

        return $creada;
    }

    /** Deja creados el área y el sector de los datos (salvo vacíos o largos, que son errores a probar). */
    protected function conUbicacion(array $datos): array
    {
        $area = Texto::limpio($datos['area'] ?? null);
        $sector = Texto::limpio($datos['sector'] ?? null);
        if ($area !== '' && mb_strlen($area) <= 120) {
            $this->ubicacion($area, ...($sector !== '' && mb_strlen($sector) <= 120 ? [$sector] : []));
        }

        return $datos;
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
        return $this->conUbicacion($cambios + [
            'tipo' => 'pc', 'clasificacion' => 'pc', 'nombre' => 'PC nueva', 'numero_inventario' => 'inf-0002', 'ip' => '10.0.0.2',
            'sistema_operativo' => 'Windows 11', 'area' => 'Guardia', 'sector' => 'Triage',
            'componentes' => [
                ['tipo' => 'Procesador', 'nombre' => '', 'marca' => 'Intel', 'modelo' => 'Core i5-12500'],
                ['tipo' => 'Memoria RAM', 'nombre' => 'DDR4', 'marca' => '', 'modelo' => '8 GB'],
                ['tipo' => 'Disco', 'nombre' => 'SSD', 'marca' => '', 'modelo' => '480 GB'],
            ],
        ]);
    }
}
