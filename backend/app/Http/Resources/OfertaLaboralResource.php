<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfertaLaboralResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $salarioFormateado = null;
        if ($this->salario_min !== null || $this->salario_max !== null) {
            $moneda = $this->moneda ?: 'USD';
            $min = $this->salario_min !== null ? number_format((float) $this->salario_min, 0) : null;
            $max = $this->salario_max !== null ? number_format((float) $this->salario_max, 0) : null;
            $salarioFormateado = $min && $max && $min !== $max
                ? "{$moneda} {$min} - {$max}"
                : "{$moneda} ".($min ?? $max);
        }

        return [
            'id_oferta' => $this->id_oferta,
            'id_fuente' => $this->id_fuente,
            'id_empresa' => $this->id_empresa,
            'id_modalidad' => $this->id_modalidad,
            'titulo' => $this->titulo,
            'empresa' => $this->whenLoaded('empresa', fn () => $this->empresa?->nombre, ''),
            'modalidad' => $this->whenLoaded('modalidad', fn () => $this->modalidad?->nombre, 'remoto'),
            'descripcion' => $this->descripcion,
            'idioma' => $this->idioma ?? 'otro',
            'salario_min' => $this->salario_min,
            'salario_max' => $this->salario_max,
            'moneda' => $this->moneda,
            'salario' => $salarioFormateado,
            'url_origen' => $this->url_origen,
            'fecha_publicacion' => $this->fecha_publicacion?->toDateString(),
            'fecha_extraccion' => $this->fecha_extraccion?->toIso8601String(),
            'vigente' => (bool) $this->vigente,
            'fuente' => new FuentePortalResource($this->whenLoaded('fuente')),
            'habilidades' => HabilidadResource::collection($this->whenLoaded('habilidades')),
        ];
    }
}
