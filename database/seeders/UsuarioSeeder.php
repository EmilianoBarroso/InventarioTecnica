<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /**
     * Usuarios de prueba (los datos son ficticios): un administrador, dos usuarios y una visor. Los usuarios son
     * también los técnicos que se eligen al registrar un mantenimiento; la visor solo consulta. Se puede repetir
     * sin duplicar.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Los usuarios de prueba no se cargan en producción: tienen una contraseña conocida.');
        }

        $usuarios = [
            ['soporte@hospital.uncu.edu.ar', 'Mariana Torres', User::ADMINISTRADOR],
            ['jorge.pereyra@hospital.uncu.edu.ar', 'Jorge Pereyra', User::USUARIO],
            ['ignacio.bustos@hospital.uncu.edu.ar', 'Ignacio Bustos', User::USUARIO],
            ['lucia.gomez@hospital.uncu.edu.ar', 'Lucía Gómez', User::VISOR],
        ];

        foreach ($usuarios as [$email, $nombre, $rol]) {
            User::updateOrCreate(['email' => $email], ['name' => $nombre, 'rol' => $rol, 'password' => 'inventario']);
        }
    }
}
