<?php

namespace App\Services\Usuarios;

use App\Models\User;
use App\Services\Concerns\ValidaDatos;
use App\Support\Texto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Los técnicos son los usuarios del sistema. Se crean, se editan, se desactivan, se les restablece la contraseña y los
 * Usuario y Visor también se eliminan (su nombre sigue en los registros). Siempre queda al menos un administrador activo.
 */
class TecnicoService
{
    use ValidaDatos;

    private const MINIMO_CONTRASENA = 8;

    private const AVISO_ULTIMO_ADMINISTRADOR = 'Tiene que quedar al menos un administrador activo.';

    /** Nombre, correo y rol recortados; la contraseña (solo al crear) va tal cual, sin recortar. */
    public function limpiar(array $datos): array
    {
        return [
            'name' => Texto::limpio($datos['nombre'] ?? null),
            'email' => Str::lower(Texto::limpio($datos['email'] ?? null)),
            'rol' => Texto::limpio($datos['rol'] ?? null),
            'password' => is_string($datos['password'] ?? null) ? $datos['password'] : '',
            'password_confirmation' => is_string($datos['password_confirmation'] ?? null) ? $datos['password_confirmation'] : '',
        ];
    }

    /** Los errores por campo de un alta o una edición (`$actual`: el técnico que se edita). */
    public function errores(array $d, ?User $actual = null): array
    {
        $errores = [];

        if ($d['name'] === '') {
            $errores['nombre'] = 'Indicá el nombre.';
        } elseif (mb_strlen($d['name']) > 255) {
            $errores['nombre'] = 'El nombre es demasiado largo.';
        } elseif ($this->otros($actual)->contains(fn (User $u) => Texto::normalizar($u->name) === Texto::normalizar($d['name']))) {
            $errores['nombre'] = 'Ya hay un técnico con ese nombre.';
        }

        if ($d['email'] === '') {
            $errores['email'] = 'Indicá el correo.';
        } elseif (mb_strlen($d['email']) > 255 || ! filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errores['email'] = 'Ese correo no es válido.';
        } elseif ($this->otros($actual)->contains(fn (User $u) => Texto::normalizar($u->email) === Texto::normalizar($d['email']))) {
            $errores['email'] = 'Ya hay un técnico con ese correo.';
        }

        if (! array_key_exists($d['rol'], User::ROLES)) {
            $errores['rol'] = 'Elegí el rol.';
        }

        return $actual ? $errores : $errores + $this->erroresContrasena($d);
    }

    /** La contraseña nueva: 8 caracteres o más, escrita dos veces. */
    public function erroresContrasena(array $d): array
    {
        if (mb_strlen($d['password']) < self::MINIMO_CONTRASENA) {
            return ['password' => 'La contraseña tiene que tener al menos '.self::MINIMO_CONTRASENA.' caracteres.'];
        }
        if ($d['password'] !== $d['password_confirmation']) {
            return ['password_confirmation' => 'Las contraseñas no coinciden.'];
        }

        return [];
    }

    public function crear(array $d): User
    {
        return User::create([
            'name' => $d['name'], 'email' => $d['email'], 'rol' => $d['rol'], 'password' => $d['password'], 'activo' => true,
        ]);
    }

    /**
     * Cambia nombre, correo y rol. Si cambia el nombre, también en los mantenimientos que hizo (los textos `usuario`
     * de movimientos, compras y cambios de fecha guardan lo que pasó y no se tocan).
     */
    public function actualizar(User $tecnico, array $d, User $quien): User
    {
        if ($tecnico->is($quien) && $tecnico->esAdministrador() && $d['rol'] !== User::ADMINISTRADOR) {
            $this->lanzar(['general' => 'No podés quitarte el rol de administrador: pedíselo a otro administrador.']);
        }
        if ($tecnico->esAdministrador() && $d['rol'] !== User::ADMINISTRADOR && $this->quedaSinAdministrador($tecnico)) {
            $this->lanzar(['general' => self::AVISO_ULTIMO_ADMINISTRADOR]);
        }

        return DB::transaction(function () use ($tecnico, $d) {
            $cambioNombre = $tecnico->name !== $d['name'];
            $tecnico->update(['name' => $d['name'], 'email' => $d['email'], 'rol' => $d['rol']]);
            if ($cambioNombre) {
                $tecnico->mantenimientos()->update(['tecnico' => $d['name']]);
            }

            return $tecnico;
        });
    }

    public function desactivar(User $tecnico, User $quien): void
    {
        if ($tecnico->is($quien)) {
            $this->lanzar(['general' => 'No podés desactivarte a vos mismo.']);
        }
        if ($tecnico->activo && $tecnico->esAdministrador() && $this->quedaSinAdministrador($tecnico)) {
            $this->lanzar(['general' => self::AVISO_ULTIMO_ADMINISTRADOR]);
        }

        DB::transaction(function () use ($tecnico) {
            $tecnico->update(['activo' => false]);
            $this->cerrarSesiones($tecnico);
        });
    }

    public function activar(User $tecnico): void
    {
        $tecnico->update(['activo' => true]);
    }

    /**
     * Solo Usuario y Visor: así nadie se elimina a sí mismo y siempre queda un administrador. Sus mantenimientos
     * conservan el nombre (`tecnico_id` queda en null por la FK).
     */
    public function eliminar(User $tecnico): void
    {
        DB::transaction(function () use ($tecnico) {
            // Se relee bloqueado: si justo le cambiaron el rol, vale el de ahora.
            $actual = User::lockForUpdate()->findOrFail($tecnico->id);
            if ($actual->esAdministrador()) {
                $this->lanzar(['general' => 'Un administrador no se elimina: primero cambiale el rol.']);
            }
            // La tabla de sesiones no tiene FK: se borran a mano.
            $this->cerrarSesiones($actual);
            $actual->delete();
        });
    }

    /** El administrador le pone una contraseña nueva; se cierran las sesiones que tuviera abiertas. */
    public function restablecerContrasena(User $tecnico, array $d): void
    {
        $this->lanzar($this->erroresContrasena($d));

        DB::transaction(function () use ($tecnico, $d) {
            $tecnico->update(['password' => $d['password']]);
            $this->cerrarSesiones($tecnico);
        });
    }

    /** Cada usuario cambia la suya, con la actual como prueba de que es él. `$d`: actual, password, password_confirmation. */
    public function cambiarMiContrasena(User $usuario, array $d): void
    {
        $actual = is_string($d['actual'] ?? null) ? $d['actual'] : '';
        $errores = [];
        if ($actual === '') {
            $errores['actual'] = 'Indicá tu contraseña actual.';
        } elseif (! Hash::check($actual, $usuario->password)) {
            $errores['actual'] = 'La contraseña actual no es correcta.';
        }
        $this->lanzar($errores + $this->erroresContrasena($this->limpiar($d)));

        DB::transaction(function () use ($usuario, $d) {
            $usuario->update(['password' => $d['password']]);
            // Las sesiones abiertas en otras computadoras se cierran; la de ahora sigue.
            $this->cerrarSesiones($usuario, session()->getId());
        });
    }

    /** Borra sus sesiones abiertas (menos `$menos`) y renueva el «recordarme». */
    public function cerrarSesiones(User $tecnico, ?string $menos = null): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $tecnico->id)
                ->when($menos, fn ($q) => $q->where('id', '!=', $menos))->delete();
        }
        $tecnico->forceFill(['remember_token' => Str::random(60)])->save();
    }

    /** Los demás usuarios (para comparar nombre y correo con los que ya existen). */
    private function otros(?User $actual)
    {
        return User::when($actual, fn ($q) => $q->whereKeyNot($actual->id))->get(['id', 'name', 'email']);
    }

    /** Si, sin este, no queda ningún administrador activo. */
    private function quedaSinAdministrador(User $tecnico): bool
    {
        return ! User::activos()->where('rol', User::ADMINISTRADOR)->whereKeyNot($tecnico->id)->exists();
    }
}
