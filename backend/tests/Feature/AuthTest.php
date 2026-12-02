<?php

namespace Tests\Feature;

use App\Models\User;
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
}
