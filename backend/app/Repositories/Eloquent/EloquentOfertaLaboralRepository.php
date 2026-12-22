<?php

namespace App\Repositories\Eloquent;

use App\Models\OfertaLaboral;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentOfertaLaboralRepository implements OfertaLaboralRepositoryInterface
{
    public function listarPaginadas(array $filtros = [], int $porPagina = 12): LengthAwarePaginator
    {
        $query = OfertaLaboral::query()
            ->with(['fuente', 'empresa', 'modalidad', 'habilidades'])
            ->where('vigente', true);

        $this->aplicarFiltros($query, $filtros);

        return $query
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id_oferta')
            ->paginate($porPagina);
    }

    /** @param array<string, mixed> $filtros */
    private function aplicarFiltros(Builder $query, array $filtros): void
    {
        $this->aplicarFiltroBuscar($query, $filtros['buscar'] ?? null);
        $this->aplicarFiltroModalidad($query, $filtros['modalidad'] ?? null);
        $this->aplicarFiltroIdioma($query, $filtros['idioma'] ?? null);
        $this->aplicarFiltroTecnologias($query, $filtros);
    }

    private function aplicarFiltroBuscar(Builder $query, mixed $buscar): void
    {
        $texto = trim((string) ($buscar ?? ''));
        if ($texto === '') {
            return;
        }

        // Búsqueda multi-palabra: cada token debe aparecer en título, descripción,
        // empresa o alguna habilidad asociada (AND entre tokens).
        $tokens = preg_split('/\s+/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_slice(array_values(array_unique($tokens)), 0, 8);
        if ($tokens === []) {
            return;
        }

        foreach ($tokens as $token) {
            $limpio = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token);
            $termino = '%'.$limpio.'%';

            $query->where(function (Builder $q) use ($termino) {
                $q->where('titulo', 'like', $termino)
                    ->orWhere('descripcion', 'like', $termino)
                    ->orWhereHas('empresa', fn (Builder $eq) => $eq->where('nombre', 'like', $termino))
                    ->orWhereHas('habilidades', fn (Builder $hq) => $hq->where('nombre', 'like', $termino));
            });
        }
    }

    private function aplicarFiltroModalidad(Builder $query, mixed $modalidad): void
    {
        $nombre = trim((string) ($modalidad ?? ''));
        if ($nombre === '') {
            return;
        }
        $query->whereHas('modalidad', fn (Builder $mq) => $mq->where('nombre', $nombre));
    }

    private function aplicarFiltroIdioma(Builder $query, mixed $idioma): void
    {
        $valor = strtolower(trim((string) ($idioma ?? '')));
        if (! in_array($valor, ['es', 'en', 'otro'], true)) {
            return;
        }
        $query->where('idioma', $valor);
    }

    /** @param array<string, mixed> $filtros */
    private function aplicarFiltroTecnologias(Builder $query, array $filtros): void
    {
        $ids = $this->normalizarTecnologias($filtros['tecnologias'] ?? []);
        if ($ids === []) {
            $idHabilidad = (int) ($filtros['id_habilidad'] ?? 0);
            if ($idHabilidad > 0) {
                $ids = [$idHabilidad];
            }
        }
        if ($ids === []) {
            return;
        }

        $modo = strtolower((string) ($filtros['modo'] ?? 'any')) === 'all' ? 'all' : 'any';

        if ($modo === 'all') {
            foreach ($ids as $id) {
                $query->whereHas(
                    'habilidades',
                    fn (Builder $hq) => $hq->where('habilidades.id_habilidad', $id)
                );
            }

            return;
        }

        $query->whereHas(
            'habilidades',
            fn (Builder $hq) => $hq->whereIn('habilidades.id_habilidad', $ids)
        );
    }

    /** @return array<int, int> */
    private function normalizarTecnologias(mixed $tecnologias): array
    {
        if (is_string($tecnologias) || is_numeric($tecnologias)) {
            $tecnologias = explode(',', (string) $tecnologias);
        }
        if (! is_array($tecnologias)) {
            return [];
        }

        $ids = [];
        foreach ($tecnologias as $valor) {
            if (! is_scalar($valor)) {
                continue;
            }
            $id = (int) $valor;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    public function facetasTecnologias(array $filtros = []): Collection
    {
        $query = OfertaLaboral::query()->where('vigente', true);
        $this->aplicarFiltroBuscar($query, $filtros['buscar'] ?? null);
        $this->aplicarFiltroModalidad($query, $filtros['modalidad'] ?? null);
        $this->aplicarFiltroIdioma($query, $filtros['idioma'] ?? null);

        $filas = $query->toBase()
            ->join('habilidad_oferta as ho', 'ho.id_oferta', '=', 'ofertas_laborales.id_oferta')
            ->join('habilidades as h', 'h.id_habilidad', '=', 'ho.id_habilidad')
            ->select(['h.id_habilidad', 'h.nombre', 'h.tipo'])
            ->selectRaw('COUNT(DISTINCT ofertas_laborales.id_oferta) as total_ofertas')
            ->groupBy('h.id_habilidad', 'h.nombre', 'h.tipo')
            ->orderByDesc('total_ofertas')
            ->orderBy('h.nombre')
            ->get();

        return new Collection($filas->all());
    }

    public function facetasModalidades(array $filtros = []): Collection
    {
        $query = OfertaLaboral::query()->where('vigente', true);
        $this->aplicarFiltroBuscar($query, $filtros['buscar'] ?? null);
        $this->aplicarFiltroIdioma($query, $filtros['idioma'] ?? null);
        $this->aplicarFiltroTecnologias($query, $filtros);

        $filas = $query->toBase()
            ->join('modalidades as m', 'm.id_modalidad', '=', 'ofertas_laborales.id_modalidad')
            ->select('m.nombre as modalidad')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('m.nombre')
            ->orderByDesc('total')
            ->get();

        return new Collection($filas->all());
    }

    public function facetasIdiomas(array $filtros = []): Collection
    {
        $query = OfertaLaboral::query()->where('vigente', true);
        $this->aplicarFiltroBuscar($query, $filtros['buscar'] ?? null);
        $this->aplicarFiltroModalidad($query, $filtros['modalidad'] ?? null);
        $this->aplicarFiltroTecnologias($query, $filtros);

        $filas = $query->toBase()
            ->select('idioma')
            ->selectRaw('COUNT(*) as total')
            ->whereNotNull('idioma')
            ->groupBy('idioma')
            ->get();

        return new Collection($filas->all());
    }

    public function buscarPorId(int $idOferta): ?OfertaLaboral
    {
        return OfertaLaboral::with(['fuente', 'empresa', 'modalidad', 'habilidades'])->find($idOferta);
    }

    public function buscarPorHash(string $hash): ?OfertaLaboral
    {
        return OfertaLaboral::with(['fuente', 'empresa', 'modalidad', 'habilidades'])
            ->where('hash_unico', $hash)
            ->first();
    }

    public function crear(array $datos): OfertaLaboral
    {
        return OfertaLaboral::create($datos)->load(['fuente', 'empresa', 'modalidad', 'habilidades']);
    }

    public function actualizar(OfertaLaboral $oferta, array $datos): OfertaLaboral
    {
        $oferta->update($datos);

        return $oferta->refresh()->load(['fuente', 'empresa', 'modalidad', 'habilidades']);
    }

    public function sincronizarHabilidades(OfertaLaboral $oferta, array $habilidades): OfertaLaboral
    {
        $oferta->habilidades()->sync($habilidades);

        return $oferta->refresh()->load(['fuente', 'empresa', 'modalidad', 'habilidades']);
    }

    public function topTecnologiasDemandadas(int $limite = 10, ?int $dias = null): Collection
    {
        $query = DB::table('habilidad_oferta')
            ->join('habilidades', 'habilidades.id_habilidad', '=', 'habilidad_oferta.id_habilidad')
            ->join('ofertas_laborales', 'ofertas_laborales.id_oferta', '=', 'habilidad_oferta.id_oferta')
            ->where('ofertas_laborales.vigente', true);

        if ($dias !== null) {
            $query->where('ofertas_laborales.fecha_extraccion', '>=', now()->subDays($dias));
        }

        $rows = $query
            ->select(
                'habilidades.id_habilidad',
                'habilidades.nombre',
                'habilidades.tipo',
                DB::raw('COUNT(habilidad_oferta.id_oferta) as total_ofertas')
            )
            ->groupBy('habilidades.id_habilidad', 'habilidades.nombre', 'habilidades.tipo')
            ->orderByDesc('total_ofertas')
            ->limit($limite)
            ->get();

        return new Collection($rows->all());
    }

    public function distribucionPorModalidad(): Collection
    {
        $rows = DB::table('ofertas_laborales')
            ->join('modalidades', 'modalidades.id_modalidad', '=', 'ofertas_laborales.id_modalidad')
            ->where('ofertas_laborales.vigente', true)
            ->select('modalidades.nombre as modalidad', DB::raw('COUNT(*) as total'))
            ->groupBy('modalidades.nombre')
            ->orderByDesc('total')
            ->get();

        return new Collection($rows->all());
    }

    public function contarVigentes(): int
    {
        return OfertaLaboral::where('vigente', true)->count();
    }
}
