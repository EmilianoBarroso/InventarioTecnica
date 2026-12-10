<?php

namespace App\Http\Controllers;

use App\Http\Requests\IngresarRequest;
use App\Models\User;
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
            // Solo en local: un usuario de cada rol, para probar lo que puede cada uno.
            'usuariosDePrueba' => app()->isLocal()
                ? [
                    'password' => 'inventario',
                    'usuarios' => [
                        ['email' => 'soporte@hospital.uncu.edu.ar', 'rol' => User::ROLES[User::ADMINISTRADOR]],
                        ['email' => 'jorge.pereyra@hospital.uncu.edu.ar', 'rol' => User::ROLES[User::USUARIO]],
                        ['email' => 'lucia.gomez@hospital.uncu.edu.ar', 'rol' => User::ROLES[User::VISOR]],
                    ],
                ]
                : null,
        ]);
    }

    public function ingresar(IngresarRequest $request): RedirectResponse
    {
        $credenciales = $request->only('email', 'password');

        if (! Auth::attempt($credenciales, $request->boolean('recordarme'))) {
            throw ValidationException::withMessages(['general' => 'El correo o la contraseña no son correctos.']);
        }

        if (! Auth::user()->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages(['general' => User::AVISO_DESACTIVADO]);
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
