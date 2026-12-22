<?php

namespace Tests\Feature;

use App\Models\Habilidad;
use App\Models\Idioma;
use Database\Seeders\HabilidadSeeder;
use Database\Seeders\IdiomaSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolSeeder::class, HabilidadSeeder::class, IdiomaSeeder::class]);
    }

    private function registrarUsuario(string $nombreUsuario = 'usuario1'): array
    {
        $response = $this->postJson('/api/registro', [
            'nombre_usuario' => $nombreUsuario,
            'nombre' => 'Usuario',
            'apellido' => 'Prueba',
            'email' => $nombreUsuario.'@ejemplo.com',
            'password' => 'Clave1234',
            'password_confirmation' => 'Clave1234',
        ])->assertStatus(201);

        return [
            'token' => $response->json('data.token'),
            'id_usuario' => $response->json('data.usuario.id_usuario'),
            'id_perfil' => $response->json('data.usuario.perfil.id_perfil'),
        ];
    }

    public function test_actualizar_perfil_basico(): void
    {
        $user = $this->registrarUsuario();

        $this->withToken($user['token'])
            ->putJson('/api/perfil', [
                'titular' => 'Ingeniero de Software Backend',
                'resumen' => 'Especialista en Laravel y bases de datos relacionales.',
                'ubicacion' => 'La Paz, Bolivia',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.titular', 'Ingeniero de Software Backend')
            ->assertJsonPath('data.ubicacion', 'La Paz, Bolivia');

        $this->withToken($user['token'])
            ->getJson('/api/perfil')
            ->assertStatus(200)
            ->assertJsonPath('data.titular', 'Ingeniero de Software Backend');
    }

    public function test_crud_completo_de_enlaces_formaciones_y_experiencias(): void
    {
        $user = $this->registrarUsuario();

        // Enlaces CRUD
        $enlaceRes = $this->withToken($user['token'])
            ->postJson('/api/perfil/enlaces', [
                'tipo' => 'GitHub',
                'url' => 'https://github.com/ejemplo',
            ])
            ->assertStatus(201);

        $idEnlace = $enlaceRes->json('data.id_enlace');

        $this->withToken($user['token'])
            ->getJson('/api/perfil/enlaces')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->withToken($user['token'])
            ->putJson("/api/perfil/enlaces/{$idEnlace}", [
                'tipo' => 'LinkedIn',
                'url' => 'https://linkedin.com/in/ejemplo',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.tipo', 'LinkedIn');

        $this->withToken($user['token'])
            ->deleteJson("/api/perfil/enlaces/{$idEnlace}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('enlaces_profesionales', ['id_enlace' => $idEnlace]);

        // Formaciones CRUD
        $formacionRes = $this->withToken($user['token'])
            ->postJson('/api/perfil/formaciones', [
                'institucion' => 'Universidad Privada Domingo Savio',
                'titulo' => 'Ingeniería de Sistemas',
                'fecha_inicio' => '2022-02-01',
                'fecha_fin' => '2026-12-10',
            ])
            ->assertStatus(201);

        $idFormacion = $formacionRes->json('data.id_formacion');

        $this->withToken($user['token'])
            ->putJson("/api/perfil/formaciones/{$idFormacion}", [
                'institucion' => 'UPDS',
                'titulo' => 'Lic. en Ingeniería de Sistemas',
                'fecha_inicio' => '2022-02-01',
                'fecha_fin' => null,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.institucion', 'UPDS');

        $this->withToken($user['token'])
            ->deleteJson("/api/perfil/formaciones/{$idFormacion}")
            ->assertStatus(200);

        // Experiencias CRUD
        $expRes = $this->withToken($user['token'])
            ->postJson('/api/perfil/experiencias', [
                'empresa' => 'Tech Bolivia S.R.L.',
                'cargo' => 'Desarrollador Full Stack',
                'descripcion' => 'Desarrollo de APIs REST y SPAs con Vue.',
                'fecha_inicio' => '2024-01-15',
                'fecha_fin' => '2025-06-30',
            ])
            ->assertStatus(201);

        $idExperiencia = $expRes->json('data.id_experiencia');

        $this->withToken($user['token'])
            ->putJson("/api/perfil/experiencias/{$idExperiencia}", [
                'empresa' => 'Tech Bolivia S.R.L.',
                'cargo' => 'Desarrollador Senior',
                'descripcion' => 'Liderazgo técnico.',
                'fecha_inicio' => '2024-01-15',
                'fecha_fin' => null,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.cargo', 'Desarrollador Senior');

        $this->withToken($user['token'])
            ->deleteJson("/api/perfil/experiencias/{$idExperiencia}")
            ->assertStatus(200);
    }

    public function test_usuario_no_puede_leer_ni_modificar_datos_de_otro(): void
    {
        $dueno = $this->registrarUsuario('dueno');
        $intruso = $this->registrarUsuario('intruso');

        $idEnlace = $this->withToken($dueno['token'])
            ->postJson('/api/perfil/enlaces', [
                'tipo' => 'GitHub',
                'url' => 'https://github.com/dueno',
            ])->json('data.id_enlace');

        $idFormacion = $this->withToken($dueno['token'])
            ->postJson('/api/perfil/formaciones', [
                'institucion' => 'UPDS',
                'titulo' => 'Sistemas',
                'fecha_inicio' => '2022-01-01',
            ])->json('data.id_formacion');

        $idExperiencia = $this->withToken($dueno['token'])
            ->postJson('/api/perfil/experiencias', [
                'empresa' => 'Acme',
                'cargo' => 'Dev',
                'fecha_inicio' => '2023-01-01',
            ])->json('data.id_experiencia');

        // Al cambiar de token en un mismo test PHPUnit, limpiamos la caché del guard en memoria
        $this->app['auth']->forgetGuards();

        $this->withToken($intruso['token'])
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'intruso@ejemplo.com');

        // Intruso intenta leer, editar y eliminar enlaces
        $this->withToken($intruso['token'])->getJson("/api/perfil/enlaces/{$idEnlace}")->assertStatus(403);
        $this->withToken($intruso['token'])->putJson("/api/perfil/enlaces/{$idEnlace}", [
            'tipo' => 'Otro',
            'url' => 'https://ejemplo.com',
        ])->assertStatus(403);
        $this->withToken($intruso['token'])->deleteJson("/api/perfil/enlaces/{$idEnlace}")->assertStatus(403);

        // Intruso intenta leer, editar y eliminar formaciones
        $this->withToken($intruso['token'])->getJson("/api/perfil/formaciones/{$idFormacion}")->assertStatus(403);
        $this->withToken($intruso['token'])->putJson("/api/perfil/formaciones/{$idFormacion}", [
            'institucion' => 'Hack',
            'titulo' => 'Hack',
            'fecha_inicio' => '2022-01-01',
        ])->assertStatus(403);
        $this->withToken($intruso['token'])->deleteJson("/api/perfil/formaciones/{$idFormacion}")->assertStatus(403);

        // Intruso intenta leer, editar y eliminar experiencias
        $this->withToken($intruso['token'])->getJson("/api/perfil/experiencias/{$idExperiencia}")->assertStatus(403);
        $this->withToken($intruso['token'])->putJson("/api/perfil/experiencias/{$idExperiencia}", [
            'empresa' => 'Hack',
            'cargo' => 'Hack',
            'fecha_inicio' => '2023-01-01',
        ])->assertStatus(403);
        $this->withToken($intruso['token'])->deleteJson("/api/perfil/experiencias/{$idExperiencia}")->assertStatus(403);
    }

    public function test_validacion_de_fechas_rechaza_fecha_fin_anterior_a_inicio(): void
    {
        $user = $this->registrarUsuario();

        $this->withToken($user['token'])
            ->postJson('/api/perfil/formaciones', [
                'institucion' => 'UPDS',
                'titulo' => 'Ingeniería',
                'fecha_inicio' => '2025-05-01',
                'fecha_fin' => '2024-01-01',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fecha_fin']);

        $this->withToken($user['token'])
            ->postJson('/api/perfil/experiencias', [
                'empresa' => 'Empresa X',
                'cargo' => 'Analista',
                'fecha_inicio' => '2025-05-01',
                'fecha_fin' => '2025-04-30',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fecha_fin']);
    }

    public function test_sincronizar_habilidades_sin_duplicados_y_catalogo_con_busqueda(): void
    {
        $user = $this->registrarUsuario();

        $this->withToken($user['token'])
            ->getJson('/api/habilidades?buscar=Laravel')
            ->assertStatus(200)
            ->assertJsonPath('data.0.nombre', 'Laravel');

        $php = Habilidad::where('nombre', 'PHP')->firstOrFail();
        $vue = Habilidad::where('nombre', 'Vue.js')->firstOrFail();

        // Rechaza duplicados
        $this->withToken($user['token'])
            ->putJson('/api/perfil/habilidades', [
                'habilidades' => [
                    ['id_habilidad' => $php->id_habilidad, 'nivel' => 'avanzado', 'anios_experiencia' => 3.5],
                    ['id_habilidad' => $php->id_habilidad, 'nivel' => 'basico', 'anios_experiencia' => 1.0],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['habilidades.0.id_habilidad', 'habilidades.1.id_habilidad']);

        // Sincroniza correctamente
        $this->withToken($user['token'])
            ->putJson('/api/perfil/habilidades', [
                'habilidades' => [
                    ['id_habilidad' => $php->id_habilidad, 'nivel' => 'avanzado', 'anios_experiencia' => 3.5],
                    ['id_habilidad' => $vue->id_habilidad, 'nivel' => 'intermedio', 'anios_experiencia' => 2.0],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.habilidades');

        $this->assertDatabaseHas('habilidad_perfil', [
            'id_perfil' => $user['id_perfil'],
            'id_habilidad' => $php->id_habilidad,
            'nivel' => 'avanzado',
        ]);
    }

    public function test_sincronizar_idiomas_sin_duplicados_y_catalogo(): void
    {
        $user = $this->registrarUsuario();

        $this->withToken($user['token'])
            ->getJson('/api/idiomas?buscar=Ingl')
            ->assertStatus(200)
            ->assertJsonPath('data.0.nombre', 'Inglés');

        $espanol = Idioma::where('nombre', 'Español')->firstOrFail();
        $ingles = Idioma::where('nombre', 'Inglés')->firstOrFail();

        // Rechaza duplicados
        $this->withToken($user['token'])
            ->putJson('/api/perfil/idiomas', [
                'idiomas' => [
                    ['id_idioma' => $ingles->id_idioma, 'nivel' => 'avanzado'],
                    ['id_idioma' => $ingles->id_idioma, 'nivel' => 'basico'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['idiomas.0.id_idioma', 'idiomas.1.id_idioma']);

        // Rechaza nivel inválido
        $this->withToken($user['token'])
            ->putJson('/api/perfil/idiomas', [
                'idiomas' => [
                    ['id_idioma' => $ingles->id_idioma, 'nivel' => 'experto'],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['idiomas.0.nivel']);

        // Sincroniza correctamente y persiste en perfil y CV
        $this->withToken($user['token'])
            ->putJson('/api/perfil/idiomas', [
                'idiomas' => [
                    ['id_idioma' => $espanol->id_idioma, 'nivel' => 'nativo'],
                    ['id_idioma' => $ingles->id_idioma, 'nivel' => 'intermedio'],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.idiomas');

        $this->assertDatabaseHas('idioma_perfil', [
            'id_perfil' => $user['id_perfil'],
            'id_idioma' => $espanol->id_idioma,
            'nivel' => 'nativo',
        ]);

        $this->withToken($user['token'])
            ->getJson('/api/perfil')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.idiomas');

        $this->withToken($user['token'])
            ->getJson('/api/perfil/exportar-cv')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.idiomas');
    }
}
