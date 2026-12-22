<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    protected $authPasswordName = 'password_hash';

    protected $fillable = [
        'id_rol',
        'nombre_usuario',
        'nombre',
        'apellido',
        'email',
        'password_hash',
        'activo',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function perfil(): HasOne
    {
        return $this->hasOne(Perfil::class, 'id_usuario', 'id_usuario');
    }

    public function proyectos(): HasMany
    {
        return $this->hasMany(Proyecto::class, 'id_usuario', 'id_usuario')
            ->orderByDesc('created_at');
    }

    public function fuentes(): HasMany
    {
        return $this->hasMany(FuentePortal::class, 'id_usuario', 'id_usuario');
    }

    public function esAdmin(): bool
    {
        $this->loadMissing('rol');

        return $this->rol?->nombre === 'admin';
    }
}
