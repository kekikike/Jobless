<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OfertaLaboralResource;
use App\Models\OfertaLaboral;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Services\AnalisisIAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfertaController extends Controller
{
    public function __construct(
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
        private readonly AnalisisIAService $analisisIAService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tecnologiasRaw = $request->query('tecnologias', []);
        if (is_string($tecnologiasRaw) || is_numeric($tecnologiasRaw)) {
            $tecnologiasRaw = explode(',', (string) $tecnologiasRaw);
        }
        $tecnologias = collect(is_array($tecnologiasRaw) ? $tecnologiasRaw : [])
            ->filter(fn ($valor) => is_scalar($valor))
            ->map(fn ($valor) => (int) $valor)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->take(25)
            ->values()
            ->all();

        $buscar = $request->query('buscar');
        $modalidad = $request->query('modalidad');
        $idioma = $request->query('idioma');
        $idioma = is_string($idioma) ? strtolower(trim($idioma)) : '';
        if (! in_array($idioma, ['es', 'en', 'otro'], true)) {
            $idioma = null;
        }
        $idHabilidad = $request->query('id_habilidad');

        $filtros = [
            'buscar' => is_string($buscar) ? $buscar : null,
            'modalidad' => is_string($modalidad) ? $modalidad : null,
            'idioma' => $idioma,
            'id_habilidad' => is_numeric($idHabilidad) ? (int) $idHabilidad : null,
            'tecnologias' => $tecnologias,
            'modo' => strtolower((string) $request->query('modo', 'any')) === 'all' ? 'all' : 'any',
        ];

        $ofertas = $this->ofertaRepository->listarPaginadas(
            $filtros,
            min(max($request->integer('por_pagina', 12), 1), 50)
        );

        $facetas = $this->ofertaRepository->facetasTecnologias($filtros)
            ->map(fn ($fila) => [
                'id_habilidad' => (int) $fila->id_habilidad,
                'nombre' => (string) $fila->nombre,
                'tipo' => (string) $fila->tipo,
                'total_ofertas' => (int) $fila->total_ofertas,
            ])
            ->values();

        $modalidades = $this->ofertaRepository->facetasModalidades($filtros)
            ->map(fn ($fila) => [
                'modalidad' => (string) $fila->modalidad,
                'total' => (int) $fila->total,
            ])
            ->values();

        $idiomas = $this->ofertaRepository->facetasIdiomas($filtros)
            ->map(fn ($fila) => [
                'idioma' => (string) $fila->idioma,
                'total' => (int) $fila->total,
            ])
            ->values();

        return response()->json([
            'data' => OfertaLaboralResource::collection($ofertas->items()),
            'meta' => [
                'current_page' => $ofertas->currentPage(),
                'last_page' => $ofertas->lastPage(),
                'per_page' => $ofertas->perPage(),
                'total' => $ofertas->total(),
                'facetas' => $facetas,
                'modalidades' => $modalidades,
                'idiomas' => $idiomas,
            ],
        ]);
    }

    public function show(OfertaLaboral $oferta): JsonResponse
    {
        $oferta->load(['fuente', 'empresa', 'modalidad', 'habilidades']);

        return response()->json([
            'data' => new OfertaLaboralResource($oferta),
        ]);
    }

    public function extraerSkills(Request $request, OfertaLaboral $oferta): JsonResponse
    {
        $usarIA = $request->boolean('usar_ia', false);
        $actualizada = $this->analisisIAService->extraerHabilidadesDeOferta($oferta, $usarIA);

        return response()->json([
            'message' => 'Habilidades extraídas y asociadas a la oferta.',
            'data' => new OfertaLaboralResource($actualizada),
        ]);
    }
}
