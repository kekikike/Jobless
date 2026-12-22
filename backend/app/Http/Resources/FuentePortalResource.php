<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FuentePortalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id_fuente' => $this->id_fuente,
            'nombre' => $this->nombre,
            'url_base' => $this->url_base,
            'url' => $this->url_base,
            'conector' => $this->conector,
            'activa' => (bool) $this->activa,
            'frecuencia_minutos' => (int) $this->frecuencia_minutos,
            'ofertas_count' => $this->whenCounted('ofertas'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
