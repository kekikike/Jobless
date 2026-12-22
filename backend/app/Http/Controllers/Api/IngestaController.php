<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IngestaUrlRequest;
use App\Http\Resources\OfertaLaboralResource;
use App\Http\Resources\RegistroErrorResource;
use App\Models\RegistroError;
use App\Models\TareaIngesta;
use App\Repositories\Contracts\FuentePortalRepositoryInterface;
use App\Repositories\Contracts\RegistroErrorRepositoryInterface;
use App\Services\IngestaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

class IngestaController extends Controller
{
    public function __construct(
        private readonly IngestaService $ingestaService,
        private readonly FuentePortalRepositoryInterface $fuenteRepository,
        private readonly RegistroErrorRepositoryInterface $errorRepository,
    ) {}

    public function ingerirUrl(IngestaUrlRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $fuente = ! empty($datos['id_fuente'])
            ? $this->fuenteRepository->buscarPorId((int) $datos['id_fuente'])
            : null;

        if ($fuente !== null) {
            Gate::forUser($request->user())->authorize('view', $fuente);
        }

        try {
            $resultado = $this->ingestaService->ingerirUrl(
                $datos['url'],
                $fuente,
                (bool) ($datos['usar_ia'] ?? false)
            );

            return response()->json([
                'message' => $resultado['estado'] === 'creada'
                    ? 'Oferta extraída y almacenada correctamente.'
                    : 'La oferta ya existía en el repositorio (deduplicada).',
                'estado' => $resultado['estado'],
                'data' => new OfertaLaboralResource($resultado['oferta']),
            ], $resultado['estado'] === 'creada' ? 201 : 200);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'No se pudo completar la extracción desde Firecrawl: '.$e->getMessage(),
            ], 422);
        }
    }

    public function ejecutarFuentes(Request $request): JsonResponse
    {
        $idFuente = $request->integer('id_fuente') ?: null;
        $usarIA = $request->has('usar_ia') ? $request->boolean('usar_ia') : null;
        $resumen = $this->ingestaService->ejecutarFuentes($idFuente, $usarIA, $request->user());

        return response()->json([
            'message' => 'Proceso de ingesta finalizado.',
            'data' => $resumen,
        ]);
    }

    public function errores(): JsonResponse
    {
        return response()->json([
            'data' => RegistroErrorResource::collection($this->errorRepository->listarRecientes()),
        ]);
    }

    public function tareas(): JsonResponse
    {
        $tareas = TareaIngesta::with('fuente')
            ->orderByDesc('fecha_inicio')
            ->limit(25)
            ->get()
            ->map(fn (TareaIngesta $t) => [
                'id_tarea' => $t->id_tarea,
                'id_fuente' => $t->id_fuente,
                'fuente' => $t->fuente?->nombre ?? 'URL directa',
                'estado' => $t->estado,
                'ofertas_extraidas' => $t->ofertas_extraidas,
                'ofertas_nuevas' => $t->ofertas_nuevas,
                'fecha_inicio' => $t->fecha_inicio?->toIso8601String(),
                'fecha_fin' => $t->fecha_fin?->toIso8601String(),
            ]);

        return response()->json(['data' => $tareas]);
    }

    public function resolverError(RegistroError $error): JsonResponse
    {
        $actualizado = $this->errorRepository->marcarResuelto($error);

        return response()->json([
            'message' => 'Error marcado como resuelto.',
            'data' => new RegistroErrorResource($actualizado),
        ]);
    }
}
