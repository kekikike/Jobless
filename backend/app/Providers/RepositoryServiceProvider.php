<?php

namespace App\Providers;

use App\Adapters\Contracts\AIProviderInterface;
use App\Adapters\Contracts\ScraperInterface;
use App\Adapters\FirecrawlAdapter;
use App\Adapters\GeminiAdapter;
use App\Repositories\Contracts\AnalisisAfinidadRepositoryInterface;
use App\Repositories\Contracts\CartaPresentacionRepositoryInterface;
use App\Repositories\Contracts\EnlaceRepositoryInterface;
use App\Repositories\Contracts\ExperienciaRepositoryInterface;
use App\Repositories\Contracts\FormacionRepositoryInterface;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use App\Repositories\Contracts\HabilidadRepositoryInterface;
use App\Repositories\Contracts\IdiomaRepositoryInterface;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use App\Repositories\Contracts\PostulacionRepositoryInterface;
use App\Repositories\Contracts\ProyectoPortafolioRepositoryInterface;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use App\Repositories\Contracts\RolRepositoryInterface;
use App\Repositories\Contracts\UsuarioRepositoryInterface;
use App\Repositories\Eloquent\EloquentAnalisisAfinidadRepository;
use App\Repositories\Eloquent\EloquentCartaPresentacionRepository;
use App\Repositories\Eloquent\EloquentEnlaceRepository;
use App\Repositories\Eloquent\EloquentExperienciaRepository;
use App\Repositories\Eloquent\EloquentFormacionRepository;
use App\Repositories\Eloquent\EloquentFuentePortalRepository;
use App\Repositories\Eloquent\EloquentHabilidadRepository;
use App\Repositories\Eloquent\EloquentIdiomaRepository;
use App\Repositories\Eloquent\EloquentOfertaLaboralRepository;
use App\Repositories\Eloquent\EloquentPerfilRepository;
use App\Repositories\Eloquent\EloquentPostulacionRepository;
use App\Repositories\Eloquent\EloquentProyectoPortafolioRepository;
use App\Repositories\Eloquent\EloquentRegistroErrorRepository;
use App\Repositories\Eloquent\EloquentRolRepository;
use App\Repositories\Eloquent\EloquentUsuarioRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories — Módulo 1
        $this->app->bind(RolRepositoryInterface::class, EloquentRolRepository::class);
        $this->app->bind(UsuarioRepositoryInterface::class, EloquentUsuarioRepository::class);
        $this->app->bind(PerfilRepositoryInterface::class, EloquentPerfilRepository::class);
        $this->app->bind(EnlaceRepositoryInterface::class, EloquentEnlaceRepository::class);
        $this->app->bind(FormacionRepositoryInterface::class, EloquentFormacionRepository::class);
        $this->app->bind(ExperienciaRepositoryInterface::class, EloquentExperienciaRepository::class);
        $this->app->bind(HabilidadRepositoryInterface::class, EloquentHabilidadRepository::class);
        $this->app->bind(IdiomaRepositoryInterface::class, EloquentIdiomaRepository::class);

        // Repositories — Módulos 2 a 5
        $this->app->bind(ProyectoPortafolioRepositoryInterface::class, EloquentProyectoPortafolioRepository::class);
        $this->app->bind(FuentePortalRepositoryInterface::class, EloquentFuentePortalRepository::class);
        $this->app->bind(OfertaLaboralRepositoryInterface::class, EloquentOfertaLaboralRepository::class);
        $this->app->bind(RegistroErrorRepositoryInterface::class, EloquentRegistroErrorRepository::class);
        $this->app->bind(AnalisisAfinidadRepositoryInterface::class, EloquentAnalisisAfinidadRepository::class);
        $this->app->bind(CartaPresentacionRepositoryInterface::class, EloquentCartaPresentacionRepository::class);
        $this->app->bind(PostulacionRepositoryInterface::class, EloquentPostulacionRepository::class);

        // Adapters — Integraciones externas (Firecrawl + Gemini)
        $this->app->bind(ScraperInterface::class, FirecrawlAdapter::class);
        $this->app->bind(AIProviderInterface::class, GeminiAdapter::class);
    }
}
