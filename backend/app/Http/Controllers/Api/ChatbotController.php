<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatbotMensajeRequest;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;

class ChatbotController extends Controller
{
    public function __construct(
        private readonly ChatbotService $chatbotService,
    ) {}

    public function mensaje(ChatbotMensajeRequest $request): JsonResponse
    {
        $resultado = $this->chatbotService->responder(
            $request->user(),
            (string) $request->validated('mensaje')
        );

        return response()->json([
            'data' => $resultado,
        ]);
    }
}
