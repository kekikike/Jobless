<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnlaceProfesionalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_enlace' => $this->id_enlace,
            'id_perfil' => $this->id_perfil,
            'tipo' => $this->tipo,
            'url' => $this->url,
        ];
    }
}
