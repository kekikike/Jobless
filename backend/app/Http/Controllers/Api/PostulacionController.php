<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActualizarEstadoPostulacionRequest;
use App\Http\Requests\PostulacionRequest;
use App\Http\Resources\PostulacionResource;
use App\Models\Postulacion;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Services\PostulacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostulacionController extends Controller
{
    public function __construct(
        private readonly PostulacionService $postulacionService,
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $postulaciones = $this->postulacionService->listarPorUsuario($request->user());

        return response()->json([
            'data' => PostulacionResource::collection($postulaciones),
        ]);
    }

    public function kanban(Request $request): JsonResponse
    {
        $tablero = $this->postulacionService->obtenerTableroKanban($request->user());
        $formateado = [];

        foreach ($tablero as $estado => $items) {
            $formateado[$estado] = PostulacionResource::collection($items);
        }

        return response()->json([
            'data' => $formateado,
        ]);
    }

    public function store(PostulacionRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $oferta = $this->ofertaRepository->buscarPorId((int) $datos['id_oferta']);
        abort_if(! $oferta, 404, 'Oferta laboral no encontrada.');

        $postulacion = $this->postulacionService->crear($request->user(), $oferta, $datos);

        return response()->json([
            'message' => 'Postulación registrada en tu tablero Kanban.',
            'data' => new PostulacionResource($postulacion),
        ], 201);
    }

    public function actualizarEstado(ActualizarEstadoPostulacionRequest $request, Postulacion $postulacion): JsonResponse
    {
        abort_if((int) $postulacion->id_usuario !== (int) $request->user()->id_usuario, 403, 'No tienes permiso para modificar esta postulación.');

        $actualizada = $this->postulacionService->actualizarEstado($postulacion, $request->validated());

        return response()->json([
            'message' => 'Postulación actualizada correctamente.',
            'data' => new PostulacionResource($actualizada),
        ]);
    }

    public function destroy(Request $request, Postulacion $postulacion): JsonResponse
    {
        abort_if((int) $postulacion->id_usuario !== (int) $request->user()->id_usuario, 403, 'No tienes permiso para eliminar esta postulación.');

        $this->postulacionService->eliminar($postulacion);

        return response()->json([
            'message' => 'Postulación eliminada del tablero.',
        ]);
    }
}
