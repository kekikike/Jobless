<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FuentePortalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('url_base') && $this->filled('url')) {
            $this->merge(['url_base' => $this->input('url')]);
        }
        if (! $this->filled('frecuencia_minutos') && $this->filled('frecuencia_horas')) {
            $this->merge(['frecuencia_minutos' => ((int) $this->input('frecuencia_horas')) * 60]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $fuenteId = $this->route('fuente')?->id_fuente;

        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $req = $isUpdate ? 'sometimes' : 'required';

        return [
            'nombre' => [$req, 'string', 'max:80'],
            'url_base' => [
                $req,
                'url',
                'max:255',
                Rule::unique('fuentes_portales', 'url_base')->ignore($fuenteId, 'id_fuente'),
            ],
            'conector' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['remoteok', 'wwr', 'trabajopolis', 'workana', 'arbeitnow', 'jobicy']),
            ],
            'activa' => ['sometimes', 'boolean'],
            'frecuencia_minutos' => ['sometimes', 'integer', 'min:15', 'max:10080'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre de la fuente es obligatorio.',
            'url_base.required' => 'La URL base del portal es obligatoria.',
            'url_base.url' => 'Ingresa una URL válida.',
            'url_base.unique' => 'Ya existe una fuente registrada con esa URL.',
        ];
    }
}
