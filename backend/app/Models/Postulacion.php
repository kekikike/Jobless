<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Postulacion extends Model
{
    use HasFactory;

    protected $table = 'postulaciones';

    protected $primaryKey = 'id_postulacion';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'id_oferta',
        'id_carta',
        'id_etapa',
        'fecha_postulacion',
        'fecha_actualizacion',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_postulacion' => 'datetime',
            'fecha_actualizacion' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function oferta(): BelongsTo
    {
        return $this->belongsTo(OfertaLaboral::class, 'id_oferta', 'id_oferta');
    }

    public function carta(): BelongsTo
    {
        return $this->belongsTo(CartaPresentacion::class, 'id_carta', 'id_carta');
    }

    public function etapa(): BelongsTo
    {
        return $this->belongsTo(EtapaPostulacion::class, 'id_etapa', 'id_etapa');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(HistorialEtapa::class, 'id_postulacion', 'id_postulacion')
            ->orderByDesc('fecha_cambio');
    }
}
