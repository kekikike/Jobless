<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnlaceProfesional extends Model
{
    use HasFactory;

    protected $table = 'enlaces_profesionales';

    protected $primaryKey = 'id_enlace';

    public $timestamps = false;

    protected $fillable = [
        'id_perfil',
        'tipo',
        'url',
    ];

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class, 'id_perfil', 'id_perfil');
    }
}
