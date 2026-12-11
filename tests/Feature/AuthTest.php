<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DatosDeEjemploSeeder;
use Database\Seeders\UsuarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_sesion_se_redirige_al_ingreso(): void
    {
        $this->get('/pc')->assertRedirect('/ingresar');
        $this->get('/')->assertRedirect('/ingresar');
    }

    public function test_ingresa_con_credenciales_correctas(): void
    {
        $usuario = User::factory()->create(['password' => 'secreta']);

        $this->post('/ingresar', ['email' => $usuario->email, 'password' => 'secreta'])->assertRedirect('/');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_rechaza_credenciales_incorrectas_con_aviso(): void
    {
        $usuario = User::factory()->create(['password' => 'secreta']);

        $this->post('/ingresar', ['email' => $usuario->email, 'password' => 'otra'])
            ->assertSessionHasErrors(['general' => 'El correo o la contraseña no son correctos.']);
        $this->assertGuest();
    }

    public function test_cierra_la_sesion(): void
    {
        $this->actingAs(User::factory()->create())->post('/salir')->assertRedirect('/ingresar');
        $this->assertGuest();
    }

    public function test_la_sesion_comparte_el_rol_con_su_etiqueta(): void
    {
        $this->actingAs(User::factory()->administrador()->create(['name' => 'Mariana Torres']))->get('/pc')
            ->assertInertia(fn ($p) => $p->where('auth.user.nombre', 'Mariana Torres')->where('auth.user.rol', 'Administrador')->where('auth.user.administrador', true)->etc());

        $this->actingAs(User::factory()->create())->get('/pc')
            ->assertInertia(fn ($p) => $p->where('auth.user.rol', 'Usuario')->where('auth.user.administrador', false)->etc());
    }

    public function test_el_ingreso_muestra_un_usuario_de_prueba_de_cada_rol_solo_en_local(): void
    {
        $this->get('/ingresar')->assertInertia(fn ($p) => $p->where('usuariosDePrueba', null)->etc());

        $this->app['env'] = 'local';
        $this->get('/ingresar')->assertInertia(fn ($p) => $p
            ->where('usuariosDePrueba.password', 'inventario')
            ->where('usuariosDePrueba.usuarios.0.rol', 'Administrador')
            ->where('usuariosDePrueba.usuarios.1.rol', 'Usuario')
            ->etc());
    }

    public function test_la_pagina_de_ingreso_no_se_ve_con_sesion(): void
    {
        $this->actingAs(User::factory()->create())->get('/ingresar')->assertRedirect('/');
    }

    public function test_una_contrasena_que_no_es_texto_da_error_de_validacion(): void
    {
        $usuario = User::factory()->create();

        $this->post('/ingresar', ['email' => $usuario->email, 'password' => ['x']])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_despues_de_cinco_intentos_se_frena_el_ingreso(): void
    {
        $datos = ['email' => 'nadie@hospital.uncu.edu.ar', 'password' => 'incorrecta'];
        foreach (range(1, 5) as $intento) {
            $this->post('/ingresar', $datos)->assertStatus(302);
        }

        // El sexto no llega a probar la contraseña: vuelve al formulario con el aviso.
        $this->post('/ingresar', $datos)->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Demasiados intentos', session('errors')->first('email'));
    }

    public function test_en_produccion_no_se_cargan_datos_de_ejemplo(): void
    {
        $this->app['env'] = 'production';

        foreach ([DatabaseSeeder::class, DatosDeEjemploSeeder::class, UsuarioSeeder::class] as $seeder) {
            try {
                app($seeder)->setContainer($this->app)->__invoke();
                $this->fail("$seeder se ejecutó en producción");
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('producción', $e->getMessage());
            }
        }
        $this->assertSame(0, User::count());
    }

    public function test_el_comando_crea_el_primer_administrador(): void
    {
        $this->artisan('inventario:crear-administrador')
            ->expectsQuestion('Nombre y apellido', 'Ana Gómez')
            ->expectsQuestion('Correo', 'ana@hospital.uncu.edu.ar')
            ->expectsQuestion('Contraseña (8 caracteres o más)', 'clave-segura-1')
            ->expectsQuestion('Repetí la contraseña', 'clave-segura-1')
            ->assertExitCode(0);

        $this->assertTrue(User::firstWhere('email', 'ana@hospital.uncu.edu.ar')->esAdministrador());
    }
}
