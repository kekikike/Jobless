<?php

namespace App\Http\Requests\Perfil;

use Illuminate\Foundation\Http\FormRequest;

class GuardarEnlaceRequest extends FormRequest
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
            'tipo' => ['required', 'string', 'max:30'],
            'url' => ['required', 'string', 'url', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'El tipo de enlace es obligatorio.',
            'tipo.max' => 'El tipo de enlace no puede superar los 30 caracteres.',
            'url.required' => 'La URL es obligatoria.',
            'url.url' => 'Debes ingresar una URL válida (incluyendo http:// o https://).',
            'url.max' => 'La URL no puede superar los 255 caracteres.',
        ];
    }
}
