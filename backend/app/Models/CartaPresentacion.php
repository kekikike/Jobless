<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartaPresentacion extends Model
{
    use HasFactory;

    protected $table = 'cartas_presentacion';

    protected $primaryKey = 'id_carta';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'id_oferta',
        'titulo',
        'contenido',
        'generada_con_ia',
        'parametros_ia',
        'fecha_generacion',
        'fecha_edicion',
    ];

    protected function casts(): array
    {
        return [
            'generada_con_ia' => 'boolean',
            'parametros_ia' => 'array',
            'fecha_generacion' => 'datetime',
            'fecha_edicion' => 'datetime',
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
}
