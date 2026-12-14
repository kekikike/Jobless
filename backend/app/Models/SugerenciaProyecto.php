<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SugerenciaProyecto extends Model
{
    use HasFactory;

    protected $table = 'sugerencias_proyecto';

    protected $primaryKey = 'id_sugerencia';

    public $timestamps = false;

    protected $fillable = [
        'id_oferta',
        'id_proyecto',
        'puntaje',
        'justificacion',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'puntaje' => 'float',
            'fecha' => 'datetime',
        ];
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaLaboral::class, 'id_oferta', 'id_oferta');
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'id_proyecto', 'id_proyecto');
    }
}
