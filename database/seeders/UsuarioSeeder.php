<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /**
     * Usuarios de prueba (los datos son ficticios): un administrador y dos usuarios. Los usuarios son también los
     * técnicos que se eligen al registrar un mantenimiento. Se puede repetir sin duplicar.
     */
    public function run(): void
    {
        $usuarios = [
            ['soporte@hospital.uncu.edu.ar', 'Mariana Torres', User::ADMINISTRADOR],
            ['jorge.pereyra@hospital.uncu.edu.ar', 'Jorge Pereyra', User::USUARIO],
            ['ignacio.bustos@hospital.uncu.edu.ar', 'Ignacio Bustos', User::USUARIO],
        ];

        foreach ($usuarios as [$email, $nombre, $rol]) {
            User::updateOrCreate(['email' => $email], ['name' => $nombre, 'rol' => $rol, 'password' => 'inventario']);
        }
    }
}
