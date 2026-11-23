<?php

namespace App\Http\Controllers;

use App\Http\Requests\IngresarRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Ingreso y salida con sesión de Laravel (cookie). */
class AuthController extends Controller
{
    public function formulario(): Response
    {
        return Inertia::render('Ingreso', [
            'usuarioDePrueba' => app()->isLocal()
                ? ['email' => 'soporte@hospital.uncu.edu.ar', 'password' => 'inventario']
                : null,
        ]);
    }

    public function ingresar(IngresarRequest $request): RedirectResponse
    {
        $credenciales = $request->only('email', 'password');

        if (! Auth::attempt($credenciales, $request->boolean('recordarme'))) {
            throw ValidationException::withMessages(['general' => 'El correo o la contraseña no son correctos.']);
        }

        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/ingresar');
    }
}
