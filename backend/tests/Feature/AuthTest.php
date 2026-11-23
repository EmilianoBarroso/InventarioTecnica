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

    public function test_la_pagina_de_ingreso_no_se_ve_con_sesion(): void
    {
        $this->actingAs(User::factory()->create())->get('/ingresar')->assertRedirect('/');
    }
}
