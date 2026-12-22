<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perfil extends Model
{
    use HasFactory;

    protected $table = 'perfiles';

    protected $primaryKey = 'id_perfil';

    protected $fillable = [
        'id_usuario',
        'titular',
        'resumen',
        'ubicacion',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function enlaces(): HasMany
    {
        return $this->hasMany(EnlaceProfesional::class, 'id_perfil', 'id_perfil');
    }

    public function formaciones(): HasMany
    {
        return $this->hasMany(Formacion::class, 'id_perfil', 'id_perfil')
            ->orderByDesc('fecha_inicio');
    }

    public function experiencias(): HasMany
    {
        return $this->hasMany(Experiencia::class, 'id_perfil', 'id_perfil')
            ->orderByDesc('fecha_inicio');
    }

    public function habilidades(): BelongsToMany
    {
        return $this->belongsToMany(
            Habilidad::class,
            'habilidad_perfil',
            'id_perfil',
            'id_habilidad'
        )->withPivot(['nivel', 'anios_experiencia']);
    }

    public function idiomas(): BelongsToMany
    {
        return $this->belongsToMany(
            Idioma::class,
            'idioma_perfil',
            'id_perfil',
            'id_idioma'
        )->withPivot(['nivel']);
    }

    public function calculosAfinidad(): HasMany
    {
        return $this->hasMany(CalculoAfinidad::class, 'id_perfil', 'id_perfil');
    }
}
