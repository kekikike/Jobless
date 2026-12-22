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
            'idioma' => ['sometimes', 'in:auto,es,en'],
            'longitud' => ['sometimes', 'in:corta,media'],
            'enfasis' => ['sometimes', 'in:equilibrado,tecnico,proyectos,liderazgo'],
            'id_proyecto' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_oferta.required' => 'Debes seleccionar una oferta laboral.',
            'id_oferta.exists' => 'La oferta laboral seleccionada no existe.',
            'tono.in' => 'El tono seleccionado no es válido.',
            'idioma.in' => 'El idioma seleccionado no es válido.',
            'longitud.in' => 'La longitud seleccionada no es válida.',
            'enfasis.in' => 'El énfasis seleccionado no es válido.',
        ];
    }
}
