<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HabilidadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_habilidad' => $this->id_habilidad,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo,
            'nivel' => $this->whenPivotLoaded('habilidad_perfil', fn () => $this->pivot->nivel),
            'anios_experiencia' => $this->whenPivotLoaded('habilidad_perfil', fn () => (float) $this->pivot->anios_experiencia),
        ];
    }
}
