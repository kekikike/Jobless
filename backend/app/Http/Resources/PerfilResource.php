<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerfilResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_perfil' => $this->id_perfil,
            'id_usuario' => $this->id_usuario,
            'titular' => $this->titular,
            'resumen' => $this->resumen,
            'ubicacion' => $this->ubicacion,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'enlaces' => EnlaceProfesionalResource::collection($this->whenLoaded('enlaces')),
            'formaciones' => FormacionResource::collection($this->whenLoaded('formaciones')),
            'experiencias' => ExperienciaResource::collection($this->whenLoaded('experiencias')),
            'habilidades' => HabilidadResource::collection($this->whenLoaded('habilidades')),
            'idiomas' => IdiomaResource::collection($this->whenLoaded('idiomas')),
        ];
    }
}
