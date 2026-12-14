<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProyectoPortafolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nombre' => ['required_without:titulo', 'string', 'max:120'],
            'titulo' => ['required_without:nombre', 'string', 'max:120'],
            'descripcion' => ['required', 'string', 'max:2000'],
            'tecnologias' => ['nullable', 'array', 'max:15'],
            'tecnologias.*' => ['string', 'max:80'],
            'habilidades' => ['nullable', 'array', 'max:15'],
            'habilidades.*' => ['integer', 'exists:habilidades,id_habilidad'],
            'url' => ['nullable', 'url', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required_without' => 'El nombre del proyecto es obligatorio.',
            'titulo.required_without' => 'El título del proyecto es obligatorio.',
            'descripcion.required' => 'La descripción del proyecto es obligatoria.',
            'url.url' => 'La URL del proyecto debe ser válida.',
        ];
    }
}
