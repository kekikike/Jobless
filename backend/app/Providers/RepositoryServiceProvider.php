<?php

namespace App\Providers;

use App\Repositories\Contracts\EnlaceRepositoryInterface;
use App\Repositories\Contracts\ExperienciaRepositoryInterface;
use App\Repositories\Contracts\FormacionRepositoryInterface;
use App\Repositories\Contracts\HabilidadRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use App\Repositories\Contracts\RolRepositoryInterface;
use App\Repositories\Contracts\UsuarioRepositoryInterface;
use App\Repositories\Eloquent\EloquentEnlaceRepository;
use App\Repositories\Eloquent\EloquentExperienciaRepository;
use App\Repositories\Eloquent\EloquentFormacionRepository;
use App\Repositories\Eloquent\EloquentHabilidadRepository;
use App\Repositories\Eloquent\EloquentPerfilRepository;
use App\Repositories\Eloquent\EloquentRolRepository;
use App\Repositories\Eloquent\EloquentUsuarioRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RolRepositoryInterface::class, EloquentRolRepository::class);
        $this->app->bind(UsuarioRepositoryInterface::class, EloquentUsuarioRepository::class);
        $this->app->bind(PerfilRepositoryInterface::class, EloquentPerfilRepository::class);
        $this->app->bind(EnlaceRepositoryInterface::class, EloquentEnlaceRepository::class);
        $this->app->bind(FormacionRepositoryInterface::class, EloquentFormacionRepository::class);
        $this->app->bind(ExperienciaRepositoryInterface::class, EloquentExperienciaRepository::class);
        $this->app->bind(HabilidadRepositoryInterface::class, EloquentHabilidadRepository::class);
    }
}
