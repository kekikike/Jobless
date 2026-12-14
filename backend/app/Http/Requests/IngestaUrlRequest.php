<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IngestaUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'url' => ['required', 'url', 'max:500'],
            'id_fuente' => ['nullable', 'integer', 'exists:fuentes_portales,id_fuente'],
            'usar_ia' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'url.required' => 'Debes ingresar una URL para rastrear.',
            'url.url' => 'La URL proporcionada no es válida.',
        ];
    }
}
