<?php

namespace App\Http\Requests\Perfil;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'titular' => ['required', 'string', 'max:120'],
            'resumen' => ['nullable', 'string', 'max:5000'],
            'ubicacion' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titular.required' => 'El titular profesional es obligatorio.',
            'titular.max' => 'El titular profesional no puede superar los 120 caracteres.',
            'resumen.max' => 'El resumen no puede superar los 5000 caracteres.',
            'ubicacion.max' => 'La ubicación no puede superar los 100 caracteres.',
        ];
    }
}
