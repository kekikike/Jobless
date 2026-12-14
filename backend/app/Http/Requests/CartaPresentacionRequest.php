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
