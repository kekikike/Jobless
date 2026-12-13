<?php

namespace App\Http\Requests\Perfil;

use Illuminate\Foundation\Http\FormRequest;

class SincronizarHabilidadesRequest extends FormRequest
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
            'habilidades' => ['present', 'array'],
            'habilidades.*.id_habilidad' => ['required', 'integer', 'distinct', 'exists:habilidades,id_habilidad'],
            'habilidades.*.nivel' => ['required', 'string', 'in:basico,intermedio,avanzado'],
            'habilidades.*.anios_experiencia' => ['required', 'numeric', 'min:0', 'max:99.9'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'habilidades.present' => 'Debes enviar el arreglo de habilidades.',
            'habilidades.array' => 'El formato de habilidades no es válido.',
            'habilidades.*.id_habilidad.required' => 'Cada habilidad debe indicar su identificador.',
            'habilidades.*.id_habilidad.integer' => 'El identificador de la habilidad debe ser un número entero.',
            'habilidades.*.id_habilidad.distinct' => 'No puedes repetir la misma habilidad en el perfil.',
            'habilidades.*.id_habilidad.exists' => 'Una de las habilidades seleccionadas no existe en el catálogo.',
            'habilidades.*.nivel.required' => 'El nivel es obligatorio para cada habilidad.',
            'habilidades.*.nivel.in' => 'El nivel debe ser básico, intermedio o avanzado.',
            'habilidades.*.anios_experiencia.required' => 'Los años de experiencia son obligatorios.',
            'habilidades.*.anios_experiencia.numeric' => 'Los años de experiencia deben ser un valor numérico.',
            'habilidades.*.anios_experiencia.min' => 'Los años de experiencia no pueden ser negativos.',
            'habilidades.*.anios_experiencia.max' => 'Los años de experiencia no pueden superar 99.9.',
        ];
    }
}
