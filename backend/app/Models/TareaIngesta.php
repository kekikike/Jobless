<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TareaIngesta extends Model
{
    use HasFactory;

    protected $table = 'tareas_ingesta';

    protected $primaryKey = 'id_tarea';

    public $timestamps = false;

    protected $fillable = [
        'id_fuente',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'ofertas_extraidas',
        'ofertas_nuevas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'ofertas_extraidas' => 'integer',
            'ofertas_nuevas' => 'integer',
        ];
    }

    public function fuente(): BelongsTo
    {
        return $this->belongsTo(FuentePortal::class, 'id_fuente', 'id_fuente');
    }

    public function errores(): HasMany
    {
        return $this->hasMany(RegistroError::class, 'id_tarea', 'id_tarea');
    }
}
