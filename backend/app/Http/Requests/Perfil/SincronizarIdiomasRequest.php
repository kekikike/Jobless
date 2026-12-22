<?php

namespace App\Http\Requests\Perfil;

use Illuminate\Foundation\Http\FormRequest;

class SincronizarIdiomasRequest extends FormRequest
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
            'idiomas' => ['present', 'array'],
            'idiomas.*.id_idioma' => ['required', 'integer', 'distinct', 'exists:idiomas,id_idioma'],
            'idiomas.*.nivel' => ['required', 'string', 'in:basico,intermedio,avanzado,nativo'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'idiomas.present' => 'Debes enviar el arreglo de idiomas.',
            'idiomas.array' => 'El formato de idiomas no es válido.',
            'idiomas.*.id_idioma.required' => 'Cada idioma debe indicar su identificador.',
            'idiomas.*.id_idioma.integer' => 'El identificador del idioma debe ser un número entero.',
            'idiomas.*.id_idioma.distinct' => 'No puedes repetir el mismo idioma en el perfil.',
            'idiomas.*.id_idioma.exists' => 'Uno de los idiomas seleccionados no existe en el catálogo.',
            'idiomas.*.nivel.required' => 'El nivel es obligatorio para cada idioma.',
            'idiomas.*.nivel.in' => 'El nivel del idioma debe ser básico, intermedio, avanzado o nativo.',
        ];
    }
}
