<?php

namespace Tests\Feature\Mantenimientos;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Las migraciones de la HU-13: los roles de los usuarios y el técnico de cada mantenimiento como usuario. */
class TecnicoMigracionTest extends TestCase
{
    use RefreshDatabase;

    private function migracion(string $nombre)
    {
        return require database_path("migrations/$nombre.php");
    }

    public function test_los_usuarios_que_ya_existian_pasan_a_administrador(): void
    {
        $viejo = User::factory()->create();
        DB::table('users')->where('id', $viejo->id)->update(['rol' => 'Soporte técnico']);

        $this->migracion('2026_12_01_200000_roles_de_usuarios')->up();

        $this->assertSame(User::ADMINISTRADOR, $viejo->fresh()->rol);
        $this->assertSame(User::USUARIO, User::factory()->create()->fresh()->rol, 'los nuevos son usuarios por defecto');
        $this->assertTrue($viejo->fresh()->esAdministrador());
    }

    public function test_el_rol_se_muestra_con_su_etiqueta(): void
    {
        $this->assertSame('Administrador', User::factory()->administrador()->create()->etiquetaRol());
        $this->assertSame('Usuario', User::factory()->create()->etiquetaRol());
        $this->assertFalse(User::factory()->create()->esAdministrador());
    }

    public function test_vincula_cada_mantenimiento_con_el_usuario_del_mismo_nombre_y_se_puede_deshacer(): void
    {
        $nombre = '2026_12_01_200100_tecnico_id_en_mantenimientos';
        $ignacio = User::factory()->create(['name' => 'Ignacio Bustos']);
        $this->migracion($nombre)->down();

        $pc = Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'estado' => Equipo::ALTA,
            'area_id' => Area::create(['nombre' => 'Guardia'])->id,
        ]);
        foreach (['ignacio bustos', 'Ana Gómez'] as $tecnico) {
            DB::table('mantenimientos')->insert([
                'equipo_id' => $pc->id, 'fecha' => now()->toDateString(), 'tipo' => 'preventivo', 'descripcion' => 'Limpieza',
                'tecnico' => $tecnico, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->migracion($nombre)->up();

        $this->assertSame($ignacio->id, DB::table('mantenimientos')->where('tecnico', 'ignacio bustos')->value('tecnico_id'), 'sin importar mayúsculas');
        $this->assertNull(DB::table('mantenimientos')->where('tecnico', 'Ana Gómez')->value('tecnico_id'), 'sin usuario de ese nombre queda sin vincular');
        $this->assertSame(2, DB::table('mantenimientos')->count(), 'no se pierde ningún mantenimiento');
    }

    public function test_vincula_sin_importar_las_tildes_y_al_deshacer_conserva_los_mantenimientos(): void
    {
        $nombre = '2026_12_01_200100_tecnico_id_en_mantenimientos';
        $lucia = User::factory()->create(['name' => 'Lucía Gómez']);
        $this->migracion($nombre)->down();
        $pc = Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'estado' => Equipo::ALTA,
            'area_id' => Area::create(['nombre' => 'Guardia'])->id,
        ]);
        DB::table('mantenimientos')->insert([
            'equipo_id' => $pc->id, 'fecha' => now()->toDateString(), 'tipo' => 'preventivo', 'descripcion' => 'Limpieza',
            'tecnico' => 'LUCIA GOMEZ', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->migracion($nombre)->up();
        $this->assertSame($lucia->id, DB::table('mantenimientos')->value('tecnico_id'));

        $this->migracion($nombre)->down();
        $this->assertSame('LUCIA GOMEZ', DB::table('mantenimientos')->value('tecnico'));

        // Se deja como estaba para las pruebas que siguen.
        $this->migracion($nombre)->up();
    }
}
