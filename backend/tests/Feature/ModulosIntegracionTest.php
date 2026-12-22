<?php

namespace Tests\Feature;

use App\Adapters\Contracts\AIProviderInterface;
use App\Adapters\Contracts\ScraperInterface;
use App\Models\OfertaLaboral;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModulosIntegracionTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->usuario = Usuario::where('nombre_usuario', 'lucia')->firstOrFail();
        Sanctum::actingAs($this->usuario);
    }

    public function test_crud_portafolio_proyectos(): void
    {
        $res = $this->postJson('/api/perfil/proyectos', [
            'titulo' => 'API de Analítica Tech',
            'descripcion' => 'Servicio REST en Laravel y MySQL.',
            'tecnologias' => ['Laravel', 'MySQL', 'Docker'],
            'url' => 'https://demo.ejemplo.com',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.titulo', 'API de Analítica Tech');

        $id = $res->json('data.id_proyecto');

        $this->getJson('/api/perfil/proyectos')
            ->assertOk()
            ->assertJsonFragment(['titulo' => 'API de Analítica Tech']);

        $this->putJson("/api/perfil/proyectos/{$id}", [
            'titulo' => 'API de Analítica Tech v2',
            'descripcion' => 'Actualizada con Redis.',
            'tecnologias' => ['Laravel', 'MySQL'],
        ])->assertOk()
            ->assertJsonPath('data.titulo', 'API de Analítica Tech v2');

        $this->deleteJson("/api/perfil/proyectos/{$id}")->assertOk();
    }

    public function test_ingesta_url_con_firecrawl_mock_y_deduplicacion(): void
    {
        $this->app->bind(ScraperInterface::class, fn () => new class implements ScraperInterface
        {
            public function scrape(string $url, array $opciones = []): array
            {
                return [
                    'markdown' => "# Senior Laravel & Vue Developer\n\nRequisitos: PHP, Laravel, Vue.js, MySQL, Docker.\nSalario: $3,000 USD. Modalidad remoto.",
                    'metadata' => ['title' => 'Senior Laravel & Vue Developer', 'ogSiteName' => 'TechCorp'],
                    'url' => $url,
                ];
            }
        });

        $url = 'https://ejemplo-portal.com/jobs/senior-laravel-vue';

        $primera = $this->postJson('/api/ingesta/url', ['url' => $url]);
        $primera->assertCreated()
            ->assertJsonPath('estado', 'creada')
            ->assertJsonPath('data.empresa', 'TechCorp')
            ->assertJsonPath('data.modalidad', 'remoto');

        // Segunda llamada con la misma URL debe deduplicarse
        $segunda = $this->postJson('/api/ingesta/url', ['url' => $url]);
        $segunda->assertOk()
            ->assertJsonPath('estado', 'duplicada');
    }

    public function test_analisis_afinidad_brechas_y_generacion_carta_con_ia_mock(): void
    {
        $cartaMock = "Estimado equipo de contratación:\n\n"
            ."Me dirijo a ustedes para expresar mi interés en formar parte de su equipo de desarrollo. Como desarrolladora full stack con experiencia en Laravel, Vue y MySQL, disfruto construir soluciones claras, mantenibles y orientadas a resultados que aporten valor real al negocio.\n\n"
            ."A lo largo de mi experiencia he trabajado con APIs REST, bases de datos relacionales y flujos de integración continua, cuidando siempre la calidad del código y la experiencia de las personas usuarias. Disfruto aprender herramientas nuevas y aplicarlas con criterio, documentando decisiones y colaborando con el equipo para entregar de forma sostenible.\n\n"
            ."Me motiva especialmente la oportunidad de sumar mi perfil a sus proyectos actuales, aportar iniciativa y seguir creciendo junto a un equipo que valora la mejora continua. Estoy convencida de que la combinación de mis habilidades técnicas y mi enfoque colaborativo puede contribuir positivamente a los objetivos de la organización.\n\n"
            ."Quedo atenta a cualquier consulta y a la oportunidad de conversar sobre cómo mi experiencia puede complementar a su equipo. Muchas gracias por su tiempo y consideración.\n\n"
            ."Saludos cordiales,\nLucía Fernández";

        $this->app->bind(AIProviderInterface::class, fn () => new class($cartaMock) implements AIProviderInterface
        {
            public function __construct(private readonly string $carta) {}

            public function generarTexto(string $prompt, array $opciones = []): string
            {
                return $this->carta;
            }

            public function generarJson(string $prompt, array $opciones = []): array
            {
                return ['habilidades' => ['Laravel', 'Vue.js', 'MySQL']];
            }
        });

        $oferta = OfertaLaboral::firstOrFail();

        $analisis = $this->postJson("/api/ofertas/{$oferta->id_oferta}/afinidad", [
            'forzar_ia' => true,
        ]);

        $analisis->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'porcentaje_afinidad',
                    'habilidades_coincidentes',
                    'habilidades_faltantes',
                    'proyectos_sugeridos',
                    'resumen_ia',
                    'usado_llm',
                ],
            ])
            ->assertJsonPath('data.usado_llm', true);

        $carta = $this->postJson('/api/cartas/generar', [
            'id_oferta' => $oferta->id_oferta,
            'tono' => 'profesional',
        ]);

        $carta->assertCreated()
            ->assertJsonPath('data.generada_con_ia', true)
            ->assertJsonPath('data.contenido', $cartaMock)
            ->assertJsonPath('data.parametros_ia.tono', 'profesional');
    }

    public function test_flujo_postulacion_kanban_y_dashboard(): void
    {
        $oferta = OfertaLaboral::firstOrFail();

        $creada = $this->postJson('/api/postulaciones', [
            'id_oferta' => $oferta->id_oferta,
            'notas' => 'Postulé por la plataforma.',
        ]);

        $creada->assertCreated()
            ->assertJsonPath('data.estado', 'postulado');

        $idPostulacion = $creada->json('data.id_postulacion');

        $this->patchJson("/api/postulaciones/{$idPostulacion}/estado", [
            'estado' => 'entrevista',
            'orden' => 1,
        ])->assertOk()
            ->assertJsonPath('data.estado', 'entrevista');

        $this->getJson('/api/kanban')
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['postulado', 'en_revision', 'entrevista', 'oferta', 'cerrado'],
            ]);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.personal.total_postulaciones', 1)
            ->assertJsonStructure([
                'data' => [
                    'mercado' => ['total_ofertas_vigentes', 'top_tecnologias', 'modalidades'],
                    'personal' => ['total_postulaciones', 'en_proceso', 'ofertas_recibidas', 'tasa_entrevista', 'por_estado'],
                ],
            ]);

        // Verificar que HistorialEtapa guardó ambos estados (postulado + entrevista)
        $this->assertDatabaseCount('historial_etapas', 2);
    }

    public function test_validaciones_y_aislamiento_de_propiedad_entre_usuarios(): void
    {
        $oferta = OfertaLaboral::firstOrFail();

        // Validaciones 422 en URL inválida y fuente duplicada
        $this->postJson('/api/ingesta/url', ['url' => 'no-es-una-url'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['url']);

        $this->postJson('/api/fuentes', [
            'nombre' => 'Duplicada',
            'url_base' => 'https://remoteok.com/remote-dev-jobs',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['url_base']);

        // Crear carta y postulación como lucia
        $cartaLucia = $this->postJson('/api/cartas', [
            'titulo' => 'Carta privada de Lucia',
            'contenido' => 'Contenido confidencial.',
        ])->assertCreated()->json('data.id_carta');

        $postulacionLucia = $this->postJson('/api/postulaciones', [
            'id_oferta' => $oferta->id_oferta,
            'id_carta' => $cartaLucia,
        ])->assertCreated()->json('data.id_postulacion');

        // Postulación duplicada a la misma oferta debe fallar con 422
        $this->postJson('/api/postulaciones', [
            'id_oferta' => $oferta->id_oferta,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['id_oferta']);

        // Cambiar al usuario favio y verificar aislamiento de propiedad
        $favio = Usuario::where('nombre_usuario', 'favio')->firstOrFail();
        Sanctum::actingAs($favio);

        $this->putJson("/api/cartas/{$cartaLucia}", [
            'titulo' => 'Intento',
            'contenido' => 'Intento',
        ])->assertForbidden();

        $this->patchJson("/api/postulaciones/{$postulacionLucia}/estado", [
            'estado' => 'cerrado',
        ])->assertForbidden();

        // Favio no puede adjuntar una carta de Lucia a su propia postulación
        $this->postJson('/api/postulaciones', [
            'id_oferta' => $oferta->id_oferta,
            'id_carta' => $cartaLucia,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['id_carta']);
    }

    public function test_exportar_cv_estructurado_y_monitoreo_de_tareas(): void
    {
        $this->getJson('/api/perfil/exportar-cv')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'generado_en',
                    'candidato' => ['nombre_completo', 'nombre_usuario', 'email'],
                    'habilidades',
                    'experiencias',
                    'formaciones',
                    'proyectos',
                    'enlaces',
                ],
            ]);

        $this->getJson('/api/monitoreo/tareas')
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_afinidad_se_recalcula_cuando_cambian_habilidades_del_perfil(): void
    {
        $oferta = OfertaLaboral::with('habilidades')->firstOrFail();
        $primeraSkill = $oferta->habilidades->firstOrFail();

        $inicial = $this->postJson("/api/ofertas/{$oferta->id_oferta}/afinidad", [
            'forzar_ia' => false,
        ])->assertOk();

        $porcentajeInicial = $inicial->json('data.porcentaje_afinidad');

        $this->putJson('/api/perfil/habilidades', [
            'habilidades' => [
                [
                    'id_habilidad' => $primeraSkill->id_habilidad,
                    'nivel' => 'avanzado',
                    'anios_experiencia' => 3.0,
                ],
            ],
        ])->assertOk();

        $recalculado = $this->postJson("/api/ofertas/{$oferta->id_oferta}/afinidad", [
            'forzar_ia' => false,
        ])->assertOk();

        $this->assertGreaterThan($porcentajeInicial, $recalculado->json('data.porcentaje_afinidad'));
        $this->assertContains($primeraSkill->nombre, $recalculado->json('data.habilidades_coincidentes'));
        $this->assertNotContains($primeraSkill->nombre, $recalculado->json('data.habilidades_faltantes'));
    }
}
