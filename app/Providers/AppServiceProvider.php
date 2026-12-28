<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Carbon;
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
        Carbon::setLocale('es');

        RedirectIfAuthenticated::redirectUsing(fn () => route('dashboard'));

        // El Administrador tiene acceso total, ahora y en las etapas siguientes.
        Gate::before(function (User $user): ?bool {
            return $user->esAdministrador() ? true : null;
        });

        // Acceso a la pantalla de devoluciones: requiere ver pedidos y operar devoluciones o incidencias.
        Gate::define('devoluciones.ver', function (User $user): bool {
            return $user->hasPermissionTo('pedidos.ver')
                && $user->hasAnyPermission(['devoluciones.registrar', 'incidencias.ver']);
        });
    }
}
