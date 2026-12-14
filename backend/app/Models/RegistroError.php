<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroError extends Model
{
    use HasFactory;

    protected $table = 'registros_errores';

    protected $primaryKey = 'id_error';

    public $timestamps = false;

    protected $fillable = [
        'id_tarea',
        'tipo',
        'mensaje',
        'intento',
        'fecha',
        'resuelto',
    ];

    protected function casts(): array
    {
        return [
            'intento' => 'integer',
            'fecha' => 'datetime',
            'resuelto' => 'boolean',
        ];
    }

    public function tarea(): BelongsTo
    {
        return $this->belongsTo(TareaIngesta::class, 'id_tarea', 'id_tarea');
    }
}
