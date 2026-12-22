<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartaPresentacionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id_carta' => $this->id_carta,
            'id_usuario' => $this->id_usuario,
            'id_oferta' => $this->id_oferta,
            'titulo' => $this->titulo ?: 'Carta de presentación #'.$this->id_carta,
            'contenido' => $this->contenido,
            'generada_con_ia' => (bool) $this->generada_con_ia,
            'parametros_ia' => $this->parametros_ia,
            'oferta' => new OfertaLaboralResource($this->whenLoaded('oferta')),
            'fecha_generacion' => $this->fecha_generacion?->toIso8601String(),
            'fecha_edicion' => $this->fecha_edicion?->toIso8601String(),
        ];
    }
}
