<?php

namespace App\Http\Controllers;

use Database\Seeders\DatosDeEjemploSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

/** «Restablecer datos de ejemplo»: solo en un entorno local, nunca con datos reales. */
class DatosDeEjemploController extends Controller
{
    public function restablecer(): RedirectResponse
    {
        abort_unless(app()->isLocal(), 403);

        Artisan::call('db:seed', ['--class' => DatosDeEjemploSeeder::class, '--force' => true]);

        return redirect('/');
    }
}
