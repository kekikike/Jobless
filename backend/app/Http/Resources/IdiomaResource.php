<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IdiomaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_idioma' => $this->id_idioma,
            'nombre' => $this->nombre,
            'nivel' => $this->whenPivotLoaded('idioma_perfil', fn () => $this->pivot->nivel),
        ];
    }
}
