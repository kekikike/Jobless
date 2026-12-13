<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegistroRequest;
use App\Http\Resources\AuthResource;
use App\Http\Resources\MensajeResource;
use App\Http\Resources\UsuarioResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function registro(RegistroRequest $request): JsonResponse
    {
        $resultado = $this->authService->registrar($request->validated());

        return (new AuthResource($resultado))
            ->response()
            ->setStatusCode(201);
    }

    public function login(LoginRequest $request): AuthResource
    {
        $resultado = $this->authService->login($request->validated());

        return new AuthResource($resultado);
    }

    public function logout(Request $request): MensajeResource
    {
        $this->authService->logout($request->user());

        return new MensajeResource(['mensaje' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request): UsuarioResource
    {
        $usuario = $this->authService->me($request->user());

        return new UsuarioResource($usuario);
    }
}
