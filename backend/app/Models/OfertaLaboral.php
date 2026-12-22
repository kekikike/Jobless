<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfertaLaboral extends Model
{
    use HasFactory;

    protected $table = 'ofertas_laborales';

    protected $primaryKey = 'id_oferta';

    protected $fillable = [
        'id_fuente',
        'id_empresa',
        'id_modalidad',
        'titulo',
        'descripcion',
        'idioma',
        'salario_min',
        'salario_max',
        'moneda',
        'fecha_publicacion',
        'fecha_extraccion',
        'url_origen',
        'hash_unico',
        'vigente',
    ];

    protected function casts(): array
    {
        return [
            'salario_min' => 'float',
            'salario_max' => 'float',
            'fecha_publicacion' => 'date',
            'fecha_extraccion' => 'datetime',
            'vigente' => 'boolean',
        ];
    }

    public function fuente(): BelongsTo
    {
        return $this->belongsTo(FuentePortal::class, 'id_fuente', 'id_fuente');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(Modalidad::class, 'id_modalidad', 'id_modalidad');
    }

    public function habilidades(): BelongsToMany
    {
        return $this->belongsToMany(
            Habilidad::class,
            'habilidad_oferta',
            'id_oferta',
            'id_habilidad'
        )->withPivot(['obligatoria']);
    }

    public function calculosAfinidad(): HasMany
    {
        return $this->hasMany(CalculoAfinidad::class, 'id_oferta', 'id_oferta');
    }

    public function sugerencias(): HasMany
    {
        return $this->hasMany(SugerenciaProyecto::class, 'id_oferta', 'id_oferta');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'id_oferta', 'id_oferta');
    }
}
