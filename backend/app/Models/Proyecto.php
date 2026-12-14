<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proyecto extends Model
{
    use HasFactory;

    protected $table = 'proyectos';

    protected $primaryKey = 'id_proyecto';

    protected $fillable = [
        'id_usuario',
        'nombre',
        'descripcion',
        'url',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function habilidades(): BelongsToMany
    {
        return $this->belongsToMany(
            Habilidad::class,
            'habilidad_proyecto',
            'id_proyecto',
            'id_habilidad'
        );
    }

    public function sugerencias(): HasMany
    {
        return $this->hasMany(SugerenciaProyecto::class, 'id_proyecto', 'id_proyecto');
    }
}
