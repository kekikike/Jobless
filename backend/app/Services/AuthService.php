<?php

namespace App\Services;

use App\Models\Usuario;
use App\Repositories\Contracts\PerfilRepositoryInterface;
use App\Repositories\Contracts\RolRepositoryInterface;
use App\Repositories\Contracts\UsuarioRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarioRepository,
        private readonly RolRepositoryInterface $rolRepository,
        private readonly PerfilRepositoryInterface $perfilRepository,
    ) {}

    /**
     * @param  array{nombre_usuario: string, nombre: string, apellido: string, email: string, password: string}  $datos
     * @return array{usuario: Usuario, token: string}
     */
    public function registrar(array $datos): array
    {
        return DB::transaction(function () use ($datos): array {
            $rolPostulante = $this->rolRepository->buscarPorNombre('postulante');

            $usuario = $this->usuarioRepository->crear([
                'id_rol' => $rolPostulante->id_rol,
                'nombre_usuario' => mb_strtolower(trim($datos['nombre_usuario'])),
                'nombre' => trim($datos['nombre']),
                'apellido' => trim($datos['apellido']),
                'email' => mb_strtolower(trim($datos['email'])),
                'password_hash' => Hash::make($datos['password']),
                'activo' => true,
            ]);

            $this->perfilRepository->crearParaUsuario($usuario->id_usuario);

            $token = $usuario->createToken('auth_token')->plainTextToken;

            return [
                'usuario' => $this->usuarioRepository->cargarRelaciones($usuario),
                'token' => $token,
            ];
        });
    }

    /**
     * @param  array{nombre_usuario: string, password: string}  $datos
     * @return array{usuario: Usuario, token: string}
     */
    public function login(array $datos): array
    {
        $nombreUsuario = mb_strtolower(trim($datos['nombre_usuario']));
        $usuario = $this->usuarioRepository->buscarPorNombreUsuario($nombreUsuario);

        if (! $usuario || ! Hash::check($datos['password'], $usuario->getAuthPassword())) {
            throw ValidationException::withMessages([
                'nombre_usuario' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        if (! $usuario->activo) {
            throw ValidationException::withMessages([
                'nombre_usuario' => ['Tu cuenta se encuentra desactivada. Contacta con un administrador.'],
            ]);
        }

        $token = $usuario->createToken('auth_token')->plainTextToken;

        return [
            'usuario' => $this->usuarioRepository->cargarRelaciones($usuario),
            'token' => $token,
        ];
    }

    public function logout(Usuario $usuario): void
    {
        $token = $usuario->currentAccessToken();

        if ($token !== null) {
            $token->delete();
        }
    }

    public function me(Usuario $usuario): Usuario
    {
        return $this->usuarioRepository->cargarRelaciones($usuario);
    }
}
