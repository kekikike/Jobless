<?php

namespace App\Http\Requests\Perfil;

use Illuminate\Foundation\Http\FormRequest;

class GuardarFormacionRequest extends FormRequest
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
            'institucion' => ['required', 'string', 'max:120'],
            'titulo' => ['required', 'string', 'max:120'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'institucion.required' => 'La institución es obligatoria.',
            'institucion.max' => 'La institución no puede superar los 120 caracteres.',
            'titulo.required' => 'El título o carrera es obligatorio.',
            'titulo.max' => 'El título no puede superar los 120 caracteres.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date' => 'La fecha de inicio debe tener un formato válido.',
            'fecha_fin.date' => 'La fecha de fin debe tener un formato válido.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
        ];
    }
}
