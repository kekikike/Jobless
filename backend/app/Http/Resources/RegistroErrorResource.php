<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistroErrorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id_error' => $this->id_error,
            'id_tarea' => $this->id_tarea,
            'tipo' => $this->tipo,
            'modulo' => $this->tipo,
            'mensaje' => $this->mensaje,
            'intento' => (int) $this->intento,
            'resuelto' => (bool) $this->resuelto,
            'fecha' => $this->fecha?->toIso8601String(),
        ];
    }
}
