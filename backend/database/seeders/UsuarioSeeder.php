<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /** Usuario de prueba (los datos son ficticios). */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'soporte@hospital.uncu.edu.ar'],
            ['name' => 'Mariana Torres', 'rol' => 'Soporte técnico', 'password' => 'inventario'],
        );
    }
}
