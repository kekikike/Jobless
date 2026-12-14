<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modalidad extends Model
{
    use HasFactory;

    protected $table = 'modalidades';

    protected $primaryKey = 'id_modalidad';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
    ];

    public function ofertas(): HasMany
    {
        return $this->hasMany(OfertaLaboral::class, 'id_modalidad', 'id_modalidad');
    }
}
