<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostulacionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id_postulacion' => $this->id_postulacion,
            'id_usuario' => $this->id_usuario,
            'id_oferta' => $this->id_oferta,
            'id_carta' => $this->id_carta,
            'id_etapa' => $this->id_etapa,
            'estado' => $this->whenLoaded('etapa', fn () => $this->etapa?->nombre, 'postulado'),
            'notas' => $this->notas,
            'fecha_postulacion' => $this->fecha_postulacion?->toIso8601String(),
            'fecha_actualizacion' => $this->fecha_actualizacion?->toIso8601String(),
            'oferta' => new OfertaLaboralResource($this->whenLoaded('oferta')),
            'carta' => new CartaPresentacionResource($this->whenLoaded('carta')),
            'historial' => $this->whenLoaded('historial', fn () => $this->historial->map(fn ($h) => [
                'id_historial' => $h->id_historial,
                'etapa' => $h->etapa?->nombre,
                'fecha_cambio' => $h->fecha_cambio?->toIso8601String(),
            ])->values()->all()),
        ];
    }
}
