<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Los recursos llegan a las pantallas tal cual, sin el envoltorio { data: … }.
        JsonResource::withoutWrapping();

        // Lo que solo puede el administrador (las rutas lo piden con `can:administrar`).
        Gate::define('administrar', fn (User $usuario) => $usuario->esAdministrador()
            ? Response::allow()
            : Response::deny('Esta acción es solo del administrador.'));
    }
}
