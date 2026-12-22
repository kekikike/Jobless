<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FuentePortalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $usuario = $request->user();

        return [
            'id_fuente' => $this->id_fuente,
            'id_usuario' => $this->id_usuario,
            'es_base' => $this->esBase(),
            'puede_editar' => $usuario ? $usuario->can('update', $this->resource) : false,
            'puede_eliminar' => $usuario ? $usuario->can('delete', $this->resource) : false,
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
