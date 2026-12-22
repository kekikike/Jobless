<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FuentePortal extends Model
{
    use HasFactory;

    protected $table = 'fuentes_portales';

    protected $primaryKey = 'id_fuente';

    protected $fillable = [
        'id_usuario',
        'nombre',
        'url_base',
        'conector',
        'activa',
        'frecuencia_minutos',
    ];

    protected function casts(): array
    {
        return [
            'id_usuario' => 'integer',
            'activa' => 'boolean',
            'frecuencia_minutos' => 'integer',
        ];
    }

    public function esBase(): bool
    {
        return $this->id_usuario === null;
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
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
