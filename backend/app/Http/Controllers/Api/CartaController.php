<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartaPresentacionRequest;
use App\Http\Requests\GenerarCartaRequest;
use App\Http\Requests\RefinarCartaRequest;
use App\Http\Resources\CartaPresentacionResource;
use App\Models\CartaPresentacion;
use App\Repositories\Contracts\OfertaLaboralRepositoryInterface;
use App\Services\CartaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartaController extends Controller
{
    public function __construct(
        private readonly CartaService $cartaService,
        private readonly OfertaLaboralRepositoryInterface $ofertaRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $cartas = $this->cartaService->listarPorUsuario($request->user());

        return response()->json([
            'data' => CartaPresentacionResource::collection($cartas),
        ]);
    }

    public function generar(GenerarCartaRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $oferta = $this->ofertaRepository->buscarPorId((int) $datos['id_oferta']);
        abort_if(! $oferta, 404, 'Oferta laboral no encontrada.');

        $carta = $this->cartaService->generarConIA(
            $request->user(),
            $oferta,
            (string) ($datos['tono'] ?? 'profesional'),
            $datos
        );

        return response()->json([
            'message' => $carta->generada_con_ia
                ? 'Carta de presentación generada con Gemini.'
                : 'Carta generada con plantilla base (Gemini no disponible en este momento).',
            'data' => new CartaPresentacionResource($carta),
        ], 201);
    }

    public function generarBorrador(GenerarCartaRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $oferta = $this->ofertaRepository->buscarPorId((int) $datos['id_oferta']);
        abort_if(! $oferta, 404, 'Oferta laboral no encontrada.');

        $borrador = $this->cartaService->generarBorrador($request->user(), $oferta, $datos);

        return response()->json([
            'message' => $borrador['generada_con_ia']
                ? 'Borrador generado con Gemini. Revísalo y guárdalo si te convence.'
                : 'Borrador generado con plantilla base (Gemini no disponible en este momento).',
            'data' => $borrador,
        ]);
    }

    public function refinar(RefinarCartaRequest $request, CartaPresentacion $carta): JsonResponse
    {
        abort_if((int) $carta->id_usuario !== (int) $request->user()->id_usuario, 403, 'No tienes permiso para editar esta carta.');

        $borrador = $this->cartaService->refinarBorrador(
            $request->user(),
            $carta,
            (string) $request->validated('accion')
        );

        return response()->json([
            'message' => $borrador['generada_con_ia']
                ? 'Propuesta de la IA lista. Revísala antes de aplicarla.'
                : ($borrador['advertencia'] ?? 'No se pudo ajustar la carta con IA.'),
            'data' => $borrador,
        ]);
    }

    public function store(CartaPresentacionRequest $request): JsonResponse
    {
        $carta = $this->cartaService->crearManual($request->user(), $request->validated());

        return response()->json([
            'message' => 'Carta guardada correctamente.',
            'data' => new CartaPresentacionResource($carta),
        ], 201);
    }

    public function update(CartaPresentacionRequest $request, CartaPresentacion $carta): JsonResponse
    {
        abort_if((int) $carta->id_usuario !== (int) $request->user()->id_usuario, 403, 'No tienes permiso para editar esta carta.');

        $actualizada = $this->cartaService->actualizar($carta, $request->validated());

        return response()->json([
            'message' => 'Carta actualizada correctamente.',
            'data' => new CartaPresentacionResource($actualizada),
        ]);
    }

    public function destroy(Request $request, CartaPresentacion $carta): JsonResponse
    {
        abort_if((int) $carta->id_usuario !== (int) $request->user()->id_usuario, 403, 'No tienes permiso para eliminar esta carta.');

        $this->cartaService->eliminar($carta);

        return response()->json([
            'message' => 'Carta eliminada correctamente.',
        ]);
    }
}
