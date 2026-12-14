<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProyectoPortafolioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id_proyecto' => $this->id_proyecto,
            'id_usuario' => $this->id_usuario,
            'nombre' => $this->nombre,
            'titulo' => $this->nombre,
            'descripcion' => $this->descripcion,
            'url' => $this->url,
            'tecnologias' => $this->whenLoaded('habilidades', fn () => $this->habilidades->pluck('nombre')->values()->all(), []),
            'habilidades' => HabilidadResource::collection($this->whenLoaded('habilidades')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
