<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ADMINISTRADOR = 'administrador';

    public const USUARIO = 'usuario';

    /** Lo que ve quien intenta ingresar (o sigue con la sesión abierta) con un usuario desactivado. */
    public const AVISO_DESACTIVADO = 'Tu usuario está desactivado. Pedile al administrador que lo reactive.';

    /** Los roles y cómo se muestran (el pasante queda para más adelante). */
    public const ROLES = [self::ADMINISTRADOR => 'Administrador', self::USUARIO => 'Usuario'];

    /** Un usuario nuevo está activo (igual que el valor por defecto de la columna). */
    protected $attributes = ['activo' => true];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'rol',
        'activo',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    /** Los técnicos que pueden ingresar y elegirse en un mantenimiento. */
    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('activo', true);
    }

    /** @return HasMany<Mantenimiento, $this> */
    public function mantenimientos(): HasMany
    {
        return $this->hasMany(Mantenimiento::class, 'tecnico_id');
    }

    public function esAdministrador(): bool
    {
        return $this->rol === self::ADMINISTRADOR;
    }

    /** El rol como se muestra («Administrador»). */
    public function etiquetaRol(): string
    {
        return self::ROLES[$this->rol] ?? (string) $this->rol;
    }
}
