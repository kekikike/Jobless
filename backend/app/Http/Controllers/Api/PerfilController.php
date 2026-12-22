<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\ActualizarPerfilRequest;
use App\Http\Resources\PerfilResource;
use App\Services\PerfilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function __construct(
        private readonly PerfilService $perfilService,
    ) {}

    public function show(Request $request): PerfilResource
    {
        $perfil = $this->perfilService->obtener($request->user());

        return new PerfilResource($perfil);
    }

    public function update(ActualizarPerfilRequest $request): PerfilResource
    {
        $perfil = $this->perfilService->actualizar($request->user(), $request->validated());

        return new PerfilResource($perfil);
    }

    public function exportarCv(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $perfil = $this->perfilService->obtener($usuario);
        $proyectos = $usuario->proyectos()->with('habilidades')->get();

        return response()->json([
            'data' => [
                'generado_en' => now()->toIso8601String(),
                'candidato' => [
                    'nombre_completo' => trim($usuario->nombre.' '.$usuario->apellido),
                    'nombre_usuario' => $usuario->nombre_usuario,
                    'email' => $usuario->email,
                    'titular' => $perfil->titular,
                    'ubicacion' => $perfil->ubicacion,
                    'resumen' => $perfil->resumen,
                ],
                'habilidades' => $perfil->habilidades->map(fn ($h) => [
                    'nombre' => $h->nombre,
                    'tipo' => $h->tipo,
                    'nivel' => $h->pivot->nivel,
                    'anios_experiencia' => (float) $h->pivot->anios_experiencia,
                ])->values(),
                'idiomas' => $perfil->idiomas->map(fn ($i) => [
                    'nombre' => $i->nombre,
                    'nivel' => $i->pivot->nivel,
                ])->values(),
                'experiencias' => $perfil->experiencias->map(fn ($e) => [
                    'empresa' => $e->empresa,
                    'cargo' => $e->cargo,
                    'descripcion' => $e->descripcion,
                    'fecha_inicio' => $e->fecha_inicio?->toDateString(),
                    'fecha_fin' => $e->fecha_fin?->toDateString(),
                ])->values(),
                'formaciones' => $perfil->formaciones->map(fn ($f) => [
                    'institucion' => $f->institucion,
                    'titulo' => $f->titulo,
                    'fecha_inicio' => $f->fecha_inicio?->toDateString(),
                    'fecha_fin' => $f->fecha_fin?->toDateString(),
                ])->values(),
                'proyectos' => $proyectos->map(fn ($p) => [
                    'nombre' => $p->nombre,
                    'descripcion' => $p->descripcion,
                    'url' => $p->url,
                    'tecnologias' => $p->habilidades->pluck('nombre')->values(),
                ])->values(),
                'enlaces' => $perfil->enlaces->map(fn ($l) => [
                    'tipo' => $l->tipo,
                    'url' => $l->url,
                ])->values(),
            ],
        ]);
    }
}
