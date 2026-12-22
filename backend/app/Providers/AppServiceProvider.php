<?php

namespace App\Providers;

use App\Models\EnlaceProfesional;
use App\Models\Experiencia;
use App\Models\Formacion;
use App\Models\FuentePortal;
use App\Models\Perfil;
use App\Policies\EnlaceProfesionalPolicy;
use App\Policies\ExperienciaPolicy;
use App\Policies\FormacionPolicy;
use App\Policies\FuentePortalPolicy;
use App\Policies\PerfilPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Perfil::class, PerfilPolicy::class);
        Gate::policy(EnlaceProfesional::class, EnlaceProfesionalPolicy::class);
        Gate::policy(Formacion::class, FormacionPolicy::class);
        Gate::policy(Experiencia::class, ExperienciaPolicy::class);
        Gate::policy(FuentePortal::class, FuentePortalPolicy::class);

        RateLimiter::for('auth', function (Request $request) {
            $clave = mb_strtolower((string) $request->input('nombre_usuario')).'|'.$request->ip();

            return Limit::perMinute(10)->by($clave);
        });
    }
}
