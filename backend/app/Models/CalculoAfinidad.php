<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CalculoAfinidad extends Model
{
    use HasFactory;

    protected $table = 'calculos_afinidad';

    protected $primaryKey = 'id_afinidad';

    public $timestamps = false;

    protected $fillable = [
        'id_perfil',
        'id_oferta',
        'porcentaje',
        'resumen_ia',
        'usado_llm',
        'fecha_calculo',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje' => 'float',
            'usado_llm' => 'boolean',
            'fecha_calculo' => 'datetime',
        ];
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class, 'id_perfil', 'id_perfil');
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaLaboral::class, 'id_oferta', 'id_oferta');
    }

    public function brechas(): BelongsToMany
    {
        return $this->belongsToMany(
            Habilidad::class,
            'brechas_habilidad',
            'id_afinidad',
            'id_habilidad'
        )->withPivot(['prioridad']);
    }
}
