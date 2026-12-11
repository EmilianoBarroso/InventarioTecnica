<?php

namespace Tests\Feature\Usuarios;

use App\Models\Area;
use App\Models\Equipo;
use App\Models\Mantenimiento;
use App\Models\User;
use App\Services\Usuarios\TecnicoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** HU-32: pantalla «Técnicos» (solo administrador) y «Cambiar contraseña» (todos). */
class TecnicosTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->administrador()->create(['name' => 'Mariana Torres']);
        $this->actingAs($this->admin);
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Lucía Fernández', 'email' => 'lucia@hospital.uncu.edu.ar', 'rol' => User::USUARIO,
            'password' => 'inventario1', 'password_confirmation' => 'inventario1',
        ];
    }

    private function mantenimientoDe(User $tecnico): Mantenimiento
    {
        $pc = Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'ip' => '10.0.0.1',
            'estado' => Equipo::ALTA, 'area_id' => Area::create(['nombre' => 'Guardia'])->id,
        ]);

        return Mantenimiento::create([
            'equipo_id' => $pc->id, 'fecha' => now()->toDateString(), 'tipo' => 'correctivo', 'descripcion' => 'Se cambió el disco',
            'tecnico_id' => $tecnico->id, 'tecnico' => $tecnico->name,
        ]);
    }

    public function test_el_administrador_crea_un_tecnico(): void
    {
        $this->post('/tecnicos', $this->datos())->assertSessionHasNoErrors();

        $nuevo = User::where('email', 'lucia@hospital.uncu.edu.ar')->firstOrFail();
        $this->assertSame('Lucía Fernández', $nuevo->name);
        $this->assertSame(User::USUARIO, $nuevo->rol);
        $this->assertTrue($nuevo->activo);
        $this->assertTrue(Hash::check('inventario1', $nuevo->password));
    }

    public function test_la_lista_trae_los_tecnicos_con_su_conteo(): void
    {
        $tecnico = User::factory()->create(['name' => 'Jorge Pereyra']);
        $this->mantenimientoDe($tecnico);

        $this->get('/tecnicos')->assertInertia(fn ($p) => $p->component('Tecnicos')
            ->has('tecnicos', 2)
            ->where('tecnicos.0.nombre', 'Jorge Pereyra')
            ->where('tecnicos.0.mantenimientos', 1)
            ->where('tecnicos.1.es_vos', true)
            ->has('roles', 3));
    }

    public function test_el_usuario_comun_recibe_403(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/tecnicos')->assertForbidden();
        $this->post('/tecnicos', $this->datos())->assertForbidden();
        $this->put('/tecnicos/'.$this->admin->id, $this->datos())->assertForbidden();
        $this->post('/tecnicos/'.$this->admin->id.'/desactivar')->assertForbidden();
        $this->post('/tecnicos/'.$this->admin->id.'/contrasena', ['password' => 'otra-clave-1', 'password_confirmation' => 'otra-clave-1'])->assertForbidden();
        $this->assertSame(1, User::where('rol', User::ADMINISTRADOR)->count());
    }

    public function test_datos_invalidos_o_repetidos(): void
    {
        User::factory()->create(['name' => 'Lucía Fernández', 'email' => 'otra@hospital.uncu.edu.ar']);
        User::factory()->create(['email' => 'lucia@hospital.uncu.edu.ar']);

        $this->post('/tecnicos', $this->datos(['nombre' => ' LUCIA FERNANDEZ ']))
            ->assertSessionHasErrors(['nombre' => 'Ya hay un técnico con ese nombre.']);
        $this->post('/tecnicos', $this->datos(['email' => 'Lucia@Hospital.uncu.edu.ar']))
            ->assertSessionHasErrors(['email' => 'Ya hay un técnico con ese correo.']);
        $this->post('/tecnicos', $this->datos(['nombre' => '', 'email' => '', 'rol' => 'jefe']))
            ->assertSessionHasErrors(['nombre' => 'Indicá el nombre.', 'email' => 'Indicá el correo.', 'rol' => 'Elegí el rol.']);
        $this->post('/tecnicos', $this->datos(['email' => 'no-es-un-correo']))
            ->assertSessionHasErrors(['email' => 'Ese correo no es válido.']);
        $this->post('/tecnicos', $this->datos(['password' => 'corta', 'password_confirmation' => 'corta']))
            ->assertSessionHasErrors(['password' => 'La contraseña tiene que tener al menos 8 caracteres.']);
        $this->post('/tecnicos', $this->datos(['password_confirmation' => 'distinta123']))
            ->assertSessionHasErrors(['password_confirmation' => 'Las contraseñas no coinciden.']);
    }

    public function test_editar_conserva_su_propio_nombre_y_correo(): void
    {
        $tecnico = User::factory()->create(['name' => 'Jorge Pereyra', 'email' => 'jorge@hospital.uncu.edu.ar']);

        $this->put("/tecnicos/{$tecnico->id}", ['nombre' => 'Jorge Pereyra', 'email' => 'jorge@hospital.uncu.edu.ar', 'rol' => User::ADMINISTRADOR])
            ->assertSessionHasNoErrors();

        $this->assertSame(User::ADMINISTRADOR, $tecnico->fresh()->rol);
    }

    public function test_cambiar_el_nombre_lo_cambia_en_sus_mantenimientos(): void
    {
        $tecnico = User::factory()->create(['name' => 'Jorge Pereyra']);
        $mantenimiento = $this->mantenimientoDe($tecnico);

        $this->put("/tecnicos/{$tecnico->id}", ['nombre' => 'Jorge P. Pereyra', 'email' => $tecnico->email, 'rol' => User::USUARIO])
            ->assertSessionHasNoErrors();

        $this->assertSame('Jorge P. Pereyra', $mantenimiento->fresh()->tecnico);
    }

    public function test_nadie_se_quita_el_rol_de_administrador_ni_se_desactiva_a_si_mismo(): void
    {
        $this->put("/tecnicos/{$this->admin->id}", ['nombre' => 'Mariana Torres', 'email' => $this->admin->email, 'rol' => User::USUARIO])
            ->assertSessionHasErrors(['general' => 'No podés quitarte el rol de administrador: pedíselo a otro administrador.']);
        $this->post("/tecnicos/{$this->admin->id}/desactivar")
            ->assertSessionHasErrors(['general' => 'No podés desactivarte a vos mismo.']);

        $this->assertSame(User::ADMINISTRADOR, $this->admin->fresh()->rol);
        $this->assertTrue($this->admin->fresh()->activo);
    }

    public function test_un_administrador_puede_quitarle_el_rol_o_desactivar_a_otro(): void
    {
        $otro = User::factory()->administrador()->create();
        $tercero = User::factory()->administrador()->create();

        $this->put("/tecnicos/{$otro->id}", ['nombre' => $otro->name, 'email' => $otro->email, 'rol' => User::USUARIO])->assertSessionHasNoErrors();
        $this->post("/tecnicos/{$tercero->id}/desactivar")->assertSessionHasNoErrors();

        $this->assertSame(User::USUARIO, $otro->fresh()->rol);
        $this->assertFalse($tercero->fresh()->activo);
        $this->assertTrue($this->admin->fresh()->activo);
        $this->assertTrue($this->admin->fresh()->esAdministrador());
    }

    public function test_desactiva_y_reactiva(): void
    {
        $tecnico = User::factory()->create();

        $this->post("/tecnicos/{$tecnico->id}/desactivar")->assertSessionHasNoErrors();
        $this->assertFalse($tecnico->fresh()->activo);

        $this->post("/tecnicos/{$tecnico->id}/activar")->assertSessionHasNoErrors();
        $this->assertTrue($tecnico->fresh()->activo);
    }

    public function test_desactivar_cierra_sus_sesiones_abiertas(): void
    {
        config(['session.driver' => 'database']);
        $tecnico = User::factory()->create(['remember_token' => 'viejo']);
        DB::table('sessions')->insert([
            ['id' => 's1', 'user_id' => $tecnico->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 's2', 'user_id' => $this->admin->id, 'payload' => '', 'last_activity' => time()],
        ]);

        $this->post("/tecnicos/{$tecnico->id}/desactivar")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 's1']);
        $this->assertDatabaseHas('sessions', ['id' => 's2']);
        $this->assertNotSame('viejo', $tecnico->fresh()->remember_token);
    }

    public function test_elimina_un_usuario_y_un_visor(): void
    {
        config(['session.driver' => 'database']);
        $usuario = User::factory()->create();
        $visor = User::factory()->create(['rol' => User::VISOR]);
        DB::table('sessions')->insert([
            ['id' => 's1', 'user_id' => $usuario->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 's2', 'user_id' => $this->admin->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 's3', 'user_id' => $usuario->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 's4', 'user_id' => $visor->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 's5', 'user_id' => $visor->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 's6', 'user_id' => $this->admin->id, 'payload' => '', 'last_activity' => time()],
        ]);

        $this->delete("/tecnicos/{$usuario->id}")->assertSessionHasNoErrors();
        $this->delete("/tecnicos/{$visor->id}")->assertSessionHasNoErrors();

        $this->assertModelMissing($usuario);
        $this->assertModelMissing($visor);
        foreach (['s1', 's3', 's4', 's5'] as $sesion) {
            $this->assertDatabaseMissing('sessions', ['id' => $sesion]);
        }
        $this->assertDatabaseHas('sessions', ['id' => 's2']);
        $this->assertDatabaseHas('sessions', ['id' => 's6']);
    }

    public function test_al_eliminarlo_sus_mantenimientos_conservan_el_nombre(): void
    {
        $tecnico = User::factory()->create(['name' => 'Jorge Pereyra']);
        $mantenimiento = $this->mantenimientoDe($tecnico);

        $this->delete("/tecnicos/{$tecnico->id}")->assertSessionHasNoErrors();

        $this->assertSame('Jorge Pereyra', $mantenimiento->fresh()->tecnico);
        $this->assertNull($mantenimiento->fresh()->tecnico_id);
    }

    public function test_un_administrador_no_se_elimina(): void
    {
        $otro = User::factory()->administrador()->create();

        $this->delete("/tecnicos/{$otro->id}")
            ->assertSessionHasErrors(['general' => 'Un administrador no se elimina: primero cambiale el rol.']);

        $this->assertModelExists($otro);
    }

    public function test_si_justo_lo_hicieron_administrador_no_se_elimina(): void
    {
        $tecnico = User::factory()->create();
        // Cambió en la base después de haberlo leído: el modelo en memoria todavía dice «usuario».
        User::whereKey($tecnico->id)->update(['rol' => User::ADMINISTRADOR]);

        try {
            app(TecnicoService::class)->eliminar($tecnico);
            $this->fail('Se eliminó a un administrador');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('general', $e->errors());
        }

        $this->assertModelExists($tecnico);
    }

    public function test_solo_el_administrador_elimina(): void
    {
        $victima = User::factory()->create();

        $this->actingAs(User::factory()->create())->delete("/tecnicos/{$victima->id}")->assertForbidden();
        $this->actingAs(User::factory()->create(['rol' => User::VISOR]))->delete("/tecnicos/{$victima->id}")->assertForbidden();

        $this->assertModelExists($victima);
    }

    public function test_restablece_la_contrasena(): void
    {
        $tecnico = User::factory()->create();

        $this->post("/tecnicos/{$tecnico->id}/contrasena", ['password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors(['password' => 'La contraseña tiene que tener al menos 8 caracteres.']);
        $this->post("/tecnicos/{$tecnico->id}/contrasena", ['password' => 'nueva-clave-1', 'password_confirmation' => 'otra-clave-1'])
            ->assertSessionHasErrors(['password_confirmation' => 'Las contraseñas no coinciden.']);
        $this->post("/tecnicos/{$tecnico->id}/contrasena", ['password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nueva-clave-1', $tecnico->fresh()->password));
    }

    public function test_el_desactivado_no_ingresa(): void
    {
        $tecnico = User::factory()->create(['password' => 'secreta-123', 'activo' => false]);
        auth()->logout();

        $this->post('/ingresar', ['email' => $tecnico->email, 'password' => 'secreta-123'])
            ->assertSessionHasErrors(['general' => User::AVISO_DESACTIVADO]);
        $this->assertGuest();
    }

    public function test_el_desactivado_con_la_sesion_abierta_sale(): void
    {
        $tecnico = User::factory()->create(['activo' => false]);

        $this->actingAs($tecnico)->get('/pc')
            ->assertRedirect('/ingresar')
            ->assertSessionHasErrors(['general' => User::AVISO_DESACTIVADO]);
        $this->assertGuest();
    }

    public function test_el_desactivado_no_aparece_como_tecnico_ni_se_acepta_en_un_mantenimiento_nuevo(): void
    {
        $activo = User::factory()->create(['name' => 'Ana Activa']);
        $inactivo = User::factory()->create(['name' => 'Beto Baja', 'activo' => false]);
        $pc = Equipo::create([
            'tipo' => Equipo::PC, 'nombre' => 'PC', 'numero_inventario' => 'INF-1', 'ip' => '10.0.0.1', 'sistema_operativo' => 'Windows 11',
            'estado' => Equipo::ALTA, 'area_id' => Area::create(['nombre' => 'Guardia'])->id,
        ]);

        $this->get('/pc/mantenimientos')->assertInertia(fn ($p) => $p->where('sugerencias.tecnicos', fn ($t) => collect($t)->pluck('nombre')->contains('Ana Activa')
            && ! collect($t)->pluck('nombre')->contains('Beto Baja')));

        $this->post('/mantenimientos', [
            'equipo_id' => $pc->id, 'tipo_equipo' => 'pc', 'tipo' => 'correctivo', 'descripcion' => 'Se cambió el disco', 'tecnico_id' => $inactivo->id,
        ])->assertSessionHasErrors(['tecnico_id' => 'Ese técnico está desactivado: elegí otro.']);
        $this->assertSame(0, Mantenimiento::count());
        $this->assertNotNull($activo);
    }

    public function test_editar_un_mantenimiento_de_un_tecnico_desactivado_se_acepta(): void
    {
        $inactivo = User::factory()->create(['name' => 'Beto Baja', 'activo' => false]);
        $mantenimiento = $this->mantenimientoDe($inactivo);

        $this->put("/mantenimientos/{$mantenimiento->id}", [
            'equipo_id' => $mantenimiento->equipo_id, 'tipo_equipo' => 'pc', 'tipo' => 'preventivo', 'descripcion' => 'Limpieza',
            'tecnico_id' => $inactivo->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Limpieza', $mantenimiento->fresh()->descripcion);
    }

    public function test_cambia_su_propia_contrasena(): void
    {
        $usuario = User::factory()->create(['password' => 'actual-123']);
        $this->actingAs($usuario);

        $this->put('/mi-contrasena', ['actual' => '', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasErrors(['actual' => 'Indicá tu contraseña actual.']);
        $this->put('/mi-contrasena', ['actual' => 'incorrecta', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasErrors(['actual' => 'La contraseña actual no es correcta.']);
        $this->put('/mi-contrasena', ['actual' => 'actual-123', 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors(['password' => 'La contraseña tiene que tener al menos 8 caracteres.']);
        $this->assertTrue(Hash::check('actual-123', $usuario->fresh()->password));

        $this->put('/mi-contrasena', ['actual' => 'actual-123', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nueva-clave-1', $usuario->fresh()->password));
    }

    public function test_al_cambiar_su_contrasena_se_cierran_las_otras_sesiones(): void
    {
        config(['session.driver' => 'database']);
        $usuario = User::factory()->create(['password' => 'actual-123']);
        DB::table('sessions')->insert(['id' => 'otra-pc', 'user_id' => $usuario->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->actingAs($usuario)
            ->put('/mi-contrasena', ['actual' => 'actual-123', 'password' => 'nueva-clave-1', 'password_confirmation' => 'nueva-clave-1'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'otra-pc']);
    }

    public function test_al_editar_no_se_puede_pasar_a_otro_tecnico_desactivado(): void
    {
        $actual = User::factory()->create(['name' => 'Beto Baja', 'activo' => false]);
        $otro = User::factory()->create(['name' => 'Carla Baja', 'activo' => false]);
        $mantenimiento = $this->mantenimientoDe($actual);

        $this->put("/mantenimientos/{$mantenimiento->id}", [
            'equipo_id' => $mantenimiento->equipo_id, 'tipo_equipo' => 'pc', 'tipo' => 'preventivo', 'descripcion' => 'Limpieza',
            'tecnico_id' => $otro->id,
        ])->assertSessionHasErrors(['tecnico_id' => 'Ese técnico está desactivado: elegí otro.']);

        $this->assertSame($actual->id, $mantenimiento->fresh()->tecnico_id);
    }
}
