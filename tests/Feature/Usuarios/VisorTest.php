<?php

namespace Tests\Feature\Usuarios;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VisorTest extends TestCase
{
    use RefreshDatabase;

    private User $visor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->visor = User::factory()->create(['name' => 'Lucía Gómez', 'rol' => User::VISOR, 'password' => 'actual-123']);
        $this->actingAs($this->visor);
    }

    private function pc(): Equipo
    {
        return Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'ip' => '10.0.0.1', 'sistema_operativo' => 'Windows 11',
            'estado' => Equipo::ALTA, 'area_id' => Area::create(['nombre' => 'Guardia'])->id,
        ]);
    }

    /** Un mantenimiento de la PC con el técnico indicado (el registro que ya existía). */
    private function mantenimientoDe(Equipo $pc, User $tecnico): Mantenimiento
    {
        return Mantenimiento::create([
            'equipo_id' => $pc->id, 'fecha' => now()->toDateString(), 'tipo' => 'correctivo', 'descripcion' => 'Se cambió el disco',
            'tecnico_id' => $tecnico->id, 'tecnico' => $tecnico->name,
        ]);
    }

    public function test_el_visor_puede_consultar(): void
    {
        $pc = $this->pc();
        $rutas = [
            '/', '/pc', "/pc/{$pc->id}", '/pc/mantenimientos', '/impresoras', '/telefonos', '/telefonos/historial', '/equipos-de-red',
            '/equipos-de-red/historial', '/deposito', '/toner', '/toner/historial', '/toner/estadisticas',
        ];

        foreach ($rutas as $ruta) {
            $this->get($ruta)->assertOk()->assertInertia(fn ($p) => $p
                ->where('auth.user.rol', 'Visor')
                ->where('auth.user.puedeEditar', false)
                ->etc());
        }
    }

    public function test_el_usuario_comun_puede_editar(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/pc')->assertInertia(fn ($p) => $p->where('auth.user.puedeEditar', true)->etc());
    }

    public function test_el_visor_no_puede_cambiar_nada_en_ninguna_ruta(): void
    {
        $probadas = 0;
        foreach (Route::getRoutes() as $ruta) {
            $metodo = collect($ruta->methods())->intersect(['POST', 'PUT', 'PATCH', 'DELETE'])->first();
            if (! $metodo || ! in_array('auth', $ruta->gatherMiddleware(), true) || in_array($ruta->uri(), ['salir', 'mi-contrasena'], true)) {
                continue;
            }
            $this->call($metodo, '/'.preg_replace('/\{\w+\??\}/', '1', $ruta->uri()))->assertForbidden();
            $probadas++;
        }
        $this->assertGreaterThan(20, $probadas);
    }

    public function test_el_visor_no_abre_los_formularios(): void
    {
        $pc = $this->pc();

        $this->get('/pc/nuevo')->assertForbidden();
        $this->get("/pc/{$pc->id}/editar")->assertForbidden();
        $this->get('/impresoras/1/editar')->assertForbidden();
        $this->assertSame('PC', $pc->fresh()->nombre);
    }

    public function test_un_formulario_muestra_la_pantalla_sin_permiso(): void
    {
        $this->get('/pc/nuevo')
            ->assertForbidden()
            ->assertInertia(fn ($p) => $p->component('SinPermiso')->where('mensaje', User::AVISO_VISOR)->where('auth.user.rol', 'Visor'));
    }

    public function test_una_escritura_desde_la_app_vuelve_con_el_aviso(): void
    {
        $pc = $this->pc();

        $this->from("/pc/{$pc->id}")
            ->post("/equipos/{$pc->id}/baja", ['motivo' => 'Se rompió'], ['X-Inertia' => 'true'])
            ->assertRedirect("/pc/{$pc->id}")
            ->assertSessionHasErrors(['general' => User::AVISO_VISOR]);
        $this->assertSame(Equipo::ALTA, $pc->fresh()->estado);
    }

    public function test_el_usuario_comun_ve_sin_permiso_en_una_pantalla_del_administrador(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/tecnicos')
            ->assertForbidden()
            ->assertInertia(fn ($p) => $p->component('SinPermiso')->where('mensaje', 'Esta acción es solo del administrador.'));
    }

    public function test_el_visor_cambia_su_propia_contrasena(): void
    {
        $this->put('/mi-contrasena', ['actual' => 'actual-123', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nueva-clave-1', $this->visor->fresh()->password));
    }

    public function test_el_administrador_crea_un_visor(): void
    {
        $this->actingAs(User::factory()->administrador()->create());

        $this->post('/tecnicos', [
            'nombre' => 'Pablo Ruiz', 'email' => 'pablo.ruiz@hospital.uncu.edu.ar', 'rol' => User::VISOR,
            'password' => 'inventario1', 'password_confirmation' => 'inventario1',
        ])->assertSessionHasNoErrors();

        $this->assertSame(User::VISOR, User::where('email', 'pablo.ruiz@hospital.uncu.edu.ar')->value('rol'));
    }

    public function test_el_visor_no_figura_como_tecnico(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/pc/mantenimientos')->assertInertia(fn ($p) => $p
            ->has('sugerencias.tecnicos', 1)
            ->where('sugerencias.tecnicos', fn ($t) => ! collect($t)->pluck('nombre')->contains('Lucía Gómez'))
            ->etc());
    }

    public function test_un_mantenimiento_nuevo_con_un_visor_da_error(): void
    {
        $pc = $this->pc();
        $this->actingAs(User::factory()->create());

        $this->post('/mantenimientos', [
            'equipo_id' => $pc->id, 'tipo_equipo' => 'pc', 'tipo' => 'correctivo', 'descripcion' => 'Se cambió el disco', 'tecnico_id' => $this->visor->id,
        ])->assertSessionHasErrors(['tecnico_id' => 'Ese usuario es solo de consulta: elegí otro.']);
        $this->assertSame(0, Mantenimiento::count());
    }

    public function test_un_mantenimiento_no_se_reasigna_a_un_visor(): void
    {
        $pc = $this->pc();
        $tecnico = User::factory()->create();
        $mantenimiento = $this->mantenimientoDe($pc, $tecnico);
        $this->actingAs($tecnico);

        $this->put("/mantenimientos/{$mantenimiento->id}", [
            'equipo_id' => $pc->id, 'tipo_equipo' => 'pc', 'tipo' => 'preventivo', 'descripcion' => 'Limpieza', 'tecnico_id' => $this->visor->id,
        ])->assertSessionHasErrors(['tecnico_id' => 'Ese usuario es solo de consulta: elegí otro.']);

        $this->assertSame($tecnico->id, $mantenimiento->fresh()->tecnico_id);
    }

    public function test_un_mantenimiento_de_alguien_que_paso_a_visor_se_puede_editar(): void
    {
        $pc = $this->pc();
        $mantenimiento = $this->mantenimientoDe($pc, $this->visor);
        $this->actingAs(User::factory()->create());

        $this->put("/mantenimientos/{$mantenimiento->id}", [
            'equipo_id' => $pc->id, 'tipo_equipo' => 'pc', 'tipo' => 'preventivo', 'descripcion' => 'Limpieza', 'tecnico_id' => $this->visor->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Limpieza', $mantenimiento->fresh()->descripcion);
    }

    public function test_con_la_contrasena_actual_mal_no_se_cambia(): void
    {
        $this->put('/mi-contrasena', ['actual' => 'otra-clave', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasErrors(['actual' => 'La contraseña actual no es correcta.']);

        $this->assertTrue(Hash::check('actual-123', $this->visor->fresh()->password));
    }
}
