<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PostulacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_oferta' => ['required', 'integer', 'exists:ofertas_laborales,id_oferta'],
            'id_carta' => ['nullable', 'integer', 'exists:cartas_presentacion,id_carta'],
            'id_etapa' => ['sometimes', 'integer', 'exists:etapas_postulacion,id_etapa'],
            'estado' => ['sometimes', 'string', 'exists:etapas_postulacion,nombre'],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
