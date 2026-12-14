<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EtapaPostulacion extends Model
{
    use HasFactory;

    protected $table = 'etapas_postulacion';

    protected $primaryKey = 'id_etapa';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'id_etapa', 'id_etapa');
    }
}
