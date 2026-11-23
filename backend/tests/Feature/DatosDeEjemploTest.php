<?php

namespace Tests\Feature;

use App\Models\Equipo;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatosDeEjemploTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_datos_de_ejemplo_se_cargan_y_se_pueden_repetir(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('equipos', 47);
        $this->assertDatabaseCount('toner', 6);
        $this->assertDatabaseCount('mantenimientos', 19);
        $this->assertDatabaseCount('areas', 14);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(3, Equipo::deBaja()->count());
        $this->assertSame(3, Equipo::where('estado', Equipo::REPARACION)->count());
    }

    public function test_todas_las_pantallas_responden_con_los_datos_de_ejemplo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());

        foreach ([
            '/', '/pc', '/pc/1', '/pc/1/editar', '/pc/nuevo', '/pc/mantenimientos', '/impresoras', '/impresoras/25', '/telefonos',
            '/telefonos/33', '/routers', '/routers/43', '/routers/mantenimientos', '/toner',
        ] as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_restablecer_solo_funciona_en_un_entorno_local(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());

        $this->post('/restablecer')->assertForbidden();
    }

    public function test_restablecer_vuelve_a_los_datos_de_ejemplo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
        $this->app['env'] = 'local';
        $this->withoutMiddleware(ValidateCsrfToken::class); // en «local» sí se verifica el token; acá no es lo que se prueba
        Equipo::query()->update(['nombre' => 'Cambiado']);

        $this->post('/restablecer')->assertRedirect('/');

        $this->assertSame('PC de admisión de guardia', Equipo::find(1)->nombre);
    }
}
