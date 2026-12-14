<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfertaLaboral;
use App\Services\AnalisisIAService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalisisIAController extends Controller
{
    public function __construct(
        private readonly AnalisisIAService $analisisIAService,
    ) {}

    public function analizarAfinidad(Request $request, OfertaLaboral $oferta): JsonResponse
    {
        $forzarIA = $request->boolean('forzar_ia', false);
        $resultado = $this->analisisIAService->analizarAfinidad($request->user(), $oferta, $forzarIA);

        return response()->json([
            'data' => $resultado,
        ]);
    }
}
