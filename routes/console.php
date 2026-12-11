<?php

use App\Models\User;
use App\Services\Usuarios\TecnicoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Para la instalación: crea el primer administrador sin cargar datos de ejemplo.
Artisan::command('inventario:crear-administrador', function (TecnicoService $tecnicos) {
    $d = $tecnicos->limpiar(['nombre' => $this->ask('Nombre y apellido'), 'email' => $this->ask('Correo'), 'rol' => User::ADMINISTRADOR]);
    $d['password'] = (string) $this->secret('Contraseña (8 caracteres o más)');
    $d['password_confirmation'] = (string) $this->secret('Repetí la contraseña');

    if ($errores = $tecnicos->errores($d)) {
        array_map(fn ($error) => $this->error($error), array_values($errores));

        return 1;
    }
    $tecnicos->crear($d);
    $this->info("Se creó el administrador {$d['email']}.");

    return 0;
})->purpose('Crea un usuario administrador');
