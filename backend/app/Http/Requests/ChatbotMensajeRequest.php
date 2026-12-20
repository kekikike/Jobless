<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChatbotMensajeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mensaje' => ['required', 'string', 'min:1', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'mensaje.required' => 'Escribe una consulta para el asistente.',
            'mensaje.max' => 'La consulta no puede superar los 500 caracteres.',
        ];
    }
}
