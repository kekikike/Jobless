<?php

namespace Tests\Feature;

use App\Models\Perfil;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);
    }

    public function test_registro_crea_usuario_con_rol_postulante_y_perfil_vacio(): void
    {
        $response = $this->postJson('/api/registro', [
            'nombre_usuario' => 'carlosm',
            'nombre' => 'Carlos',
            'apellido' => 'Mendoza',
            'email' => 'carlos@ejemplo.com',
            'password' => 'Clave1234',
            'password_confirmation' => 'Clave1234',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'usuario' => [
                        'id_usuario',
                        'nombre_usuario',
                        'nombre',
                        'apellido',
                        'email',
                        'rol' => ['id_rol', 'nombre'],
                        'perfil' => ['id_perfil', 'titular', 'resumen', 'ubicacion'],
                    ],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJsonPath('data.usuario.nombre_usuario', 'carlosm')
            ->assertJsonPath('data.usuario.rol.nombre', 'postulante')
            ->assertJsonPath('data.usuario.perfil.titular', null);

        $usuario = Usuario::where('nombre_usuario', 'carlosm')->first();
        $this->assertNotNull($usuario);
        $this->assertTrue(Hash::check('Clave1234', $usuario->getAuthPassword()));
        $this->assertDatabaseHas('perfiles', [
            'id_usuario' => $usuario->id_usuario,
            'titular' => null,
        ]);
        $this->assertInstanceOf(Perfil::class, $usuario->perfil);
    }

    public function test_registro_con_email_repetido_falla_con_422(): void
    {
        $rol = Rol::where('nombre', 'postulante')->firstOrFail();

        Usuario::create([
            'id_rol' => $rol->id_rol,
            'nombre_usuario' => 'ana',
            'nombre' => 'Ana',
            'apellido' => 'López',
            'email' => 'ana@ejemplo.com',
            'password_hash' => Hash::make('Clave1234'),
            'activo' => true,
        ]);

        $response = $this->postJson('/api/registro', [
            'nombre_usuario' => 'otrapersona',
            'nombre' => 'Otra',
            'apellido' => 'Persona',
            'email' => 'ana@ejemplo.com',
            'password' => 'Clave1234',
            'password_confirmation' => 'Clave1234',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_registro_con_nombre_de_usuario_repetido_falla_con_422(): void
    {
        $rol = Rol::where('nombre', 'postulante')->firstOrFail();

        Usuario::create([
            'id_rol' => $rol->id_rol,
            'nombre_usuario' => 'ana',
            'nombre' => 'Ana',
            'apellido' => 'López',
            'email' => 'ana@ejemplo.com',
            'password_hash' => Hash::make('Clave1234'),
            'activo' => true,
        ]);

        $response = $this->postJson('/api/registro', [
            'nombre_usuario' => 'ana',
            'nombre' => 'Otra',
            'apellido' => 'Persona',
            'email' => 'otra@ejemplo.com',
            'password' => 'Clave1234',
            'password_confirmation' => 'Clave1234',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nombre_usuario']);
    }

    public function test_login_correcto_e_incorrecto(): void
    {
        $this->postJson('/api/registro', [
            'nombre_usuario' => 'luisr',
            'nombre' => 'Luis',
            'apellido' => 'Rojas',
            'email' => 'luis@ejemplo.com',
            'password' => 'Secreto123',
            'password_confirmation' => 'Secreto123',
        ])->assertStatus(201);

        $fallido = $this->postJson('/api/login', [
            'nombre_usuario' => 'luisr',
            'password' => 'Incorrecta99',
        ]);

        $fallido->assertStatus(422)
            ->assertJsonValidationErrors(['nombre_usuario']);

        $exitoso = $this->postJson('/api/login', [
            'nombre_usuario' => 'luisr',
            'password' => 'Secreto123',
        ]);

        $exitoso->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'usuario' => ['id_usuario', 'nombre_usuario', 'email', 'rol', 'perfil'],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJsonPath('data.usuario.nombre_usuario', 'luisr');
    }

    public function test_login_es_insensible_a_mayusculas_en_el_nombre_de_usuario(): void
    {
        $this->postJson('/api/registro', [
            'nombre_usuario' => 'luisr',
            'nombre' => 'Luis',
            'apellido' => 'Rojas',
            'email' => 'luis@ejemplo.com',
            'password' => 'Secreto123',
            'password_confirmation' => 'Secreto123',
        ])->assertStatus(201);

        $this->postJson('/api/login', [
            'nombre_usuario' => 'LUISR',
            'password' => 'Secreto123',
        ])->assertStatus(200);
    }

    public function test_me_sin_token_devuelve_401(): void
    {
        $this->getJson('/api/me')
            ->assertStatus(401)
            ->assertJsonStructure(['message']);
    }

    public function test_me_y_logout_con_token_funcionan_correctamente(): void
    {
        $registro = $this->postJson('/api/registro', [
            'nombre_usuario' => 'sofiap',
            'nombre' => 'Sofía',
            'apellido' => 'Paredes',
            'email' => 'sofia@ejemplo.com',
            'password' => 'ClaveSegura1',
            'password_confirmation' => 'ClaveSegura1',
        ])->assertStatus(201);

        $token = $registro->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('data.nombre_usuario', 'sofiap')
            ->assertJsonPath('data.email', 'sofia@ejemplo.com');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['mensaje']]);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertStatus(401);
    }
}
