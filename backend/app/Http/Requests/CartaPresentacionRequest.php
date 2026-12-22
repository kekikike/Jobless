<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CartaPresentacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_oferta' => ['nullable', 'integer', 'exists:ofertas_laborales,id_oferta'],
            'titulo' => ['required', 'string', 'max:200'],
            'contenido' => ['required', 'string', 'max:10000'],
            'generada_con_ia' => ['sometimes', 'boolean'],
            'parametros_ia' => ['sometimes', 'nullable', 'array'],
            'parametros_ia.tono' => ['sometimes', 'nullable', 'in:profesional,cercano,directo'],
            'parametros_ia.idioma' => ['sometimes', 'nullable', 'in:auto,es,en'],
            'parametros_ia.longitud' => ['sometimes', 'nullable', 'in:corta,media'],
            'parametros_ia.enfasis' => ['sometimes', 'nullable', 'in:equilibrado,tecnico,proyectos,liderazgo'],
            'parametros_ia.id_proyecto' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'titulo.required' => 'El título de la carta es obligatorio.',
            'contenido.required' => 'El contenido de la carta es obligatorio.',
        ];
    }
}
