<?php

namespace App\Repositories\Eloquent;

use App\Models\OfertaLaboral;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentOfertaLaboralRepository implements OfertaLaboralRepositoryInterface
{
    public function listarPaginadas(array $filtros = [], int $porPagina = 12): LengthAwarePaginator
    {
        $query = OfertaLaboral::query()
            ->with(['fuente', 'empresa', 'modalidad', 'habilidades'])
            ->where('vigente', true);

        if (! empty($filtros['buscar'])) {
            $termino = '%'.trim((string) $filtros['buscar']).'%';
            $query->where(function ($q) use ($termino) {
                $q->where('titulo', 'like', $termino)
                    ->orWhere('descripcion', 'like', $termino)
                    ->orWhereHas('empresa', fn ($eq) => $eq->where('nombre', 'like', $termino));
            });
        }

        if (! empty($filtros['modalidad'])) {
            $nombreModalidad = trim((string) $filtros['modalidad']);
            $query->whereHas('modalidad', fn ($mq) => $mq->where('nombre', $nombreModalidad));
        }

        if (! empty($filtros['id_habilidad'])) {
            $idHabilidad = (int) $filtros['id_habilidad'];
            $query->whereHas('habilidades', fn ($q) => $q->where('habilidades.id_habilidad', $idHabilidad));
        }

        return $query
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id_oferta')
            ->paginate($porPagina);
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
