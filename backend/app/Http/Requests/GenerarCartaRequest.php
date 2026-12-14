<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerarCartaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_oferta' => ['required', 'integer', 'exists:ofertas_laborales,id_oferta'],
            'tono' => ['sometimes', 'in:profesional,cercano,directo'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_oferta.required' => 'Debes seleccionar una oferta laboral.',
            'id_oferta.exists' => 'La oferta laboral seleccionada no existe.',
        ];
    }
}
