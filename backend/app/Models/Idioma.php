<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Idioma extends Model
{
    use HasFactory;

    protected $table = 'idiomas';

    protected $primaryKey = 'id_idioma';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
    ];

    public function perfiles(): BelongsToMany
    {
        return $this->belongsToMany(
            Perfil::class,
            'idioma_perfil',
            'id_idioma',
            'id_perfil'
        )->withPivot(['nivel']);
    }
}
