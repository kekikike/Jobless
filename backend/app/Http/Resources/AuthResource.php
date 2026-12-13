<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'usuario' => new UsuarioResource($this->resource['usuario']),
            'token' => $this->resource['token'],
            'token_type' => 'Bearer',
        ];
    }
}
