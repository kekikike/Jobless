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
        $ofertas = $this->ofertaRepository->listarPaginadas([
            'buscar' => $request->query('buscar'),
            'modalidad' => $request->query('modalidad'),
            'id_habilidad' => $request->query('id_habilidad'),
        ], min(max($request->integer('por_pagina', 12), 1), 50));

        return response()->json([
            'data' => OfertaLaboralResource::collection($ofertas->items()),
            'meta' => [
                'current_page' => $ofertas->currentPage(),
                'last_page' => $ofertas->lastPage(),
                'per_page' => $ofertas->perPage(),
                'total' => $ofertas->total(),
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
