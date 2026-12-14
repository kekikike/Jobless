<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarEstadoPostulacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $userId = $this->user()?->id_usuario;

        return [
            'id_etapa' => ['sometimes', 'integer', 'exists:etapas_postulacion,id_etapa'],
            'estado' => ['sometimes', 'string', 'exists:etapas_postulacion,nombre'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'id_carta' => [
                'nullable',
                'integer',
                Rule::exists('cartas_presentacion', 'id_carta')->where('id_usuario', $userId),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_etapa.exists' => 'La etapa seleccionada no es válida.',
            'estado.exists' => 'El estado seleccionado no es válido.',
            'id_carta.exists' => 'La carta seleccionada no existe o no pertenece a tu cuenta.',
            'notas.max' => 'Las notas no pueden superar los 2000 caracteres.',
        ];
    }
}
