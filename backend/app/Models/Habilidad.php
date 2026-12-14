<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Habilidad extends Model
{
    use HasFactory;

    protected $table = 'habilidades';

    protected $primaryKey = 'id_habilidad';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'tipo',
    ];

    public function perfiles(): BelongsToMany
    {
        return $this->belongsToMany(
            Perfil::class,
            'habilidad_perfil',
            'id_habilidad',
            'id_perfil'
        )->withPivot(['nivel', 'anios_experiencia']);
    }

    public function ofertas(): BelongsToMany
    {
        return $this->belongsToMany(
            OfertaLaboral::class,
            'habilidad_oferta',
            'id_habilidad',
            'id_oferta'
        )->withPivot(['obligatoria']);
    }

    public function proyectos(): BelongsToMany
    {
        return $this->belongsToMany(
            Proyecto::class,
            'habilidad_proyecto',
            'id_habilidad',
            'id_proyecto'
        );
    }
}
