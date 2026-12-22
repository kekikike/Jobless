<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuentePortal extends Model
{
    use HasFactory;

    protected $table = 'fuentes_portales';

    protected $primaryKey = 'id_fuente';

    protected $fillable = [
        'nombre',
        'url_base',
        'conector',
        'activa',
        'frecuencia_minutos',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'frecuencia_minutos' => 'integer',
        ];
    }

    public function tareas(): HasMany
    {
        return $this->hasMany(TareaIngesta::class, 'id_fuente', 'id_fuente');
    }

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaLaboral::class, 'id_fuente', 'id_fuente');
    }
}
