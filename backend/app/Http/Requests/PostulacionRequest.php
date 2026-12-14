<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostulacionRequest extends FormRequest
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
            'id_oferta' => ['required', 'integer', 'exists:ofertas_laborales,id_oferta'],
            'id_carta' => [
                'nullable',
                'integer',
                Rule::exists('cartas_presentacion', 'id_carta')->where('id_usuario', $userId),
            ],
            'id_etapa' => ['sometimes', 'integer', 'exists:etapas_postulacion,id_etapa'],
            'estado' => ['sometimes', 'string', 'exists:etapas_postulacion,nombre'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_oferta.required' => 'Debes seleccionar una oferta laboral para postular.',
            'id_oferta.exists' => 'La oferta laboral seleccionada no existe.',
            'id_carta.exists' => 'La carta seleccionada no existe o no pertenece a tu cuenta.',
            'id_etapa.exists' => 'La etapa seleccionada no es válida.',
            'estado.exists' => 'El estado seleccionado no es válido.',
            'notas.max' => 'Las notas no pueden superar los 2000 caracteres.',
        ];
    }
}
