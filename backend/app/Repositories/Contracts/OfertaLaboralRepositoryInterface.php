<?php

namespace App\Repositories\Contracts;

use App\Models\OfertaLaboral;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface OfertaLaboralRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return LengthAwarePaginator<int, OfertaLaboral>
     */
    public function listarPaginadas(array $filtros = [], int $porPagina = 12): LengthAwarePaginator;

    public function buscarPorId(int $idOferta): ?OfertaLaboral;

    public function buscarPorHash(string $hash): ?OfertaLaboral;

    /** @param array<string, mixed> $datos */
    public function crear(array $datos): OfertaLaboral;

    /** @param array<string, mixed> $datos */
    public function actualizar(OfertaLaboral $oferta, array $datos): OfertaLaboral;

    /** @param array<int, array{es_obligatoria: bool}> $habilidades */
    public function sincronizarHabilidades(OfertaLaboral $oferta, array $habilidades): OfertaLaboral;

    /** @return Collection<int, mixed> */
    public function topTecnologiasDemandadas(int $limite = 10, ?int $dias = null): Collection;

    /** @return Collection<int, mixed> */
    public function distribucionPorModalidad(): Collection;

    /**
     * Conteo de ofertas vigentes por habilidad, aplicando búsqueda y modalidad (ignora el filtro de tecnologías).
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, mixed>
     */
    public function facetasTecnologias(array $filtros = []): Collection;

    /**
     * Conteo de ofertas vigentes por modalidad, aplicando búsqueda, tecnologías e idioma
     * (ignora el filtro de modalidad).
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, mixed>
     */
    public function facetasModalidades(array $filtros = []): Collection;

    /**
     * Conteo de ofertas vigentes por idioma, aplicando búsqueda, modalidad y tecnologías
     * (ignora el filtro de idioma).
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, mixed>
     */
    public function facetasIdiomas(array $filtros = []): Collection;

    public function contarVigentes(): int;
}
