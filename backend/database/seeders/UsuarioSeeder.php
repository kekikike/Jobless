<?php

namespace Database\Seeders;

use App\Models\Perfil;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $rolAdmin = Rol::where('nombre', 'admin')->firstOrFail();
        $rolPostulante = Rol::where('nombre', 'postulante')->firstOrFail();

        $admin = Usuario::firstOrCreate(
            ['nombre_usuario' => 'favio'],
            [
                'id_rol' => $rolAdmin->id_rol,
                'nombre' => 'Favio',
                'apellido' => 'Administrador',
                'email' => 'favio@jobless.com',
                'password_hash' => Hash::make('123456'),
                'activo' => true,
            ]
        );

        Perfil::firstOrCreate(
            ['id_usuario' => $admin->id_usuario],
            [
                'titular' => 'Administrador de Plataforma',
                'resumen' => null,
                'ubicacion' => 'La Paz, Bolivia',
            ]
        );

        $postulante = Usuario::firstOrCreate(
            ['nombre_usuario' => 'lucia'],
            [
                'id_rol' => $rolPostulante->id_rol,
                'nombre' => 'Lucía',
                'apellido' => 'Fernández',
                'email' => 'lucia@jobless.com',
                'password_hash' => Hash::make('123456'),
                'activo' => true,
            ]
        );

        Perfil::firstOrCreate(
            ['id_usuario' => $postulante->id_usuario],
            [
                'titular' => 'Desarrolladora Full Stack Junior',
                'resumen' => 'Estudiante de últimos semestres enfocada en desarrollo web con Laravel, Vue y MySQL.',
                'ubicacion' => 'La Paz, Bolivia',
            ]
        );
    }
}
