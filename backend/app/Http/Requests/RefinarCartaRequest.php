<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefinarCartaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'accion' => ['required', 'in:regenerar,acortar,ampliar,mas_tecnica,mas_cercana,mas_directa'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'accion.required' => 'Debes indicar cómo quieres ajustar la carta.',
            'accion.in' => 'La acción de ajuste seleccionada no es válida.',
        ];
    }
}
