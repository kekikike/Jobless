<?php

namespace Tests\Feature;

use App\Adapters\Contracts\AIProviderInterface;
use App\Models\CartaPresentacion;
use App\Models\Empresa;
use App\Models\Habilidad;
use App\Models\Modalidad;
use App\Models\OfertaLaboral;
use App\Models\Proyecto;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartaGeneracionTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $lucia;

    private OfertaLaboral $oferta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->lucia = Usuario::where('nombre_usuario', 'lucia')->firstOrFail();
        $this->oferta = $this->crearOfertaDePrueba();
        Sanctum::actingAs($this->lucia);
    }

    /** @param array<string, mixed> $atributos */
    private function crearOfertaDePrueba(string $clave = 'base', array $atributos = []): OfertaLaboral
    {
        $empresa = Empresa::firstOrCreate(['nombre' => 'AndesCloud']);
        $modalidad = Modalidad::firstOrCreate(['nombre' => 'remoto']);

        $oferta = OfertaLaboral::create(array_merge([
            'id_empresa' => $empresa->id_empresa,
            'id_modalidad' => $modalidad->id_modalidad,
            'titulo' => 'Desarrolladora Full Stack Laravel',
            'descripcion' => 'Buscamos una desarrolladora para construir APIs con Laravel, Vue y MySQL, '
                .'con pruebas automatizadas y despliegues en Docker. Valoramos la comunicación clara y el trabajo en equipo.',
            'idioma' => 'es',
            'fecha_extraccion' => now(),
            'hash_unico' => hash('sha256', 'oferta-carta-test-'.$clave),
            'vigente' => true,
        ], $atributos));

        $habilidades = Habilidad::query()->take(3)->pluck('id_habilidad');
        $oferta->habilidades()->attach($habilidades, ['obligatoria' => true]);

        return $oferta->fresh(['empresa', 'modalidad', 'habilidades']);
    }

    private function vincularProveedorIA(string $respuesta, ?object $capturado = null): void
    {
        $this->app->bind(AIProviderInterface::class, function () use ($respuesta, $capturado) {
            return new class($respuesta, $capturado) implements AIProviderInterface
            {
                public function __construct(
                    private readonly string $respuesta,
                    private readonly ?object $capturado,
                ) {}

                public function generarTexto(string $prompt, array $opciones = []): string
                {
                    if ($this->capturado !== null) {
                        $this->capturado->prompt = $prompt;
                    }

                    return $this->respuesta;
                }

                public function generarJson(string $prompt, array $opciones = []): array
                {
                    return [];
                }
            };
        });
    }

    private function vincularProveedorIAConFallo(): void
    {
        $this->app->bind(AIProviderInterface::class, function () {
            return new class implements AIProviderInterface
            {
                public function generarTexto(string $prompt, array $opciones = []): string
                {
                    throw new \RuntimeException('Sin cuota de prueba');
                }

                public function generarJson(string $prompt, array $opciones = []): array
                {
                    return [];
                }
            };
        });
    }

    private function cartaMockLarga(): string
    {
        return "Estimado equipo de contratación:\n\n"
            ."Me dirijo a ustedes para expresar mi interés en formar parte de su equipo de desarrollo. Como desarrolladora full stack con experiencia en Laravel, Vue y MySQL, disfruto construir soluciones claras, mantenibles y orientadas a resultados que aporten valor real al negocio.\n\n"
            ."A lo largo de mi experiencia he trabajado con APIs REST, bases de datos relacionales y flujos de integración continua, cuidando siempre la calidad del código y la experiencia de las personas usuarias. Disfruto aprender herramientas nuevas y aplicarlas con criterio, documentando decisiones y colaborando con el equipo para entregar de forma sostenible.\n\n"
            ."Me motiva especialmente la oportunidad de sumar mi perfil a sus proyectos actuales, aportar iniciativa y seguir creciendo junto a un equipo que valora la mejora continua. Estoy convencida de que la combinación de mis habilidades técnicas y mi enfoque colaborativo puede contribuir positivamente a los objetivos de la organización.\n\n"
            ."Quedo atenta a cualquier consulta y a la oportunidad de conversar sobre cómo mi experiencia puede complementar a su equipo. Muchas gracias por su tiempo y consideración.\n\n"
            ."Saludos cordiales,\nLucía Fernández";
    }

    private function cartaMockCorta(): string
    {
        return "Estimado equipo de contratación:\n\n"
            ."Me interesa formar parte de su equipo como desarrolladora full stack. Tengo experiencia con Laravel, Vue y MySQL y he construido aplicaciones web completas cuidando la calidad del código y la experiencia de las personas usuarias.\n\n"
            ."En mis proyectos he trabajado con APIs REST, bases de datos relacionales y despliegues en contenedores, siempre colaborando con el equipo y documentando las decisiones técnicas.\n\n"
            ."Me gustaría conversar sobre cómo mi perfil puede aportar valor a sus objetivos actuales. Muchas gracias por su tiempo.\n\n"
            ."Saludos cordiales,\nLucía Fernández";
    }

    public function test_borrador_incluye_contexto_rico_y_no_se_persiste(): void
    {
        $capturado = new class
        {
            public string $prompt = '';
        };
        $mock = $this->cartaMockLarga();
        $this->vincularProveedorIA($mock, $capturado);

        $proyecto = Proyecto::create([
            'id_usuario' => $this->lucia->id_usuario,
            'nombre' => 'Portal de Empleo',
            'descripcion' => 'Aplicación web construida con Laravel y Vue.',
            'url' => 'https://github.com/lucia/portal',
        ]);
        $proyecto->habilidades()->attach($this->oferta->habilidades->pluck('id_habilidad'));

        $antes = CartaPresentacion::count();

        $res = $this->postJson('/api/cartas/borrador', [
            'id_oferta' => $this->oferta->id_oferta,
            'tono' => 'cercano',
            'idioma' => 'es',
            'longitud' => 'corta',
            'enfasis' => 'proyectos',
            'id_proyecto' => $proyecto->id_proyecto,
        ]);

        $res->assertOk()
            ->assertJsonPath('data.contenido', $mock)
            ->assertJsonPath('data.generada_con_ia', true)
            ->assertJsonPath('data.advertencia', null)
            ->assertJsonPath('data.parametros_ia.tono', 'cercano')
            ->assertJsonPath('data.parametros_ia.idioma', 'es')
            ->assertJsonPath('data.parametros_ia.longitud', 'corta')
            ->assertJsonPath('data.parametros_ia.enfasis', 'proyectos')
            ->assertJsonPath('data.parametros_ia.id_proyecto', $proyecto->id_proyecto);

        $this->assertStringContainsString($this->oferta->titulo, $res->json('data.titulo'));
        $this->assertSame($antes, CartaPresentacion::count());

        $this->assertStringContainsString('Descripción de la vacante:', $capturado->prompt);
        $this->assertStringContainsString('Portal de Empleo', $capturado->prompt);
        $this->assertStringContainsString('https://github.com/lucia/portal', $capturado->prompt);
        $this->assertStringContainsString('Habilidades que coinciden con la vacante:', $capturado->prompt);
        $this->assertStringContainsString('No inventes', $capturado->prompt);
        $this->assertStringContainsString('cercano y humano', $capturado->prompt);
        $this->assertStringContainsString('entre 120 y 160 palabras', $capturado->prompt);

        $descripcion = trim(preg_replace('/\s+/u', ' ', $this->oferta->descripcion) ?? '');
        $this->assertStringContainsString(mb_substr($descripcion, 0, 40), $capturado->prompt);
    }

    public function test_borrador_por_defecto_usa_idioma_de_la_oferta(): void
    {
        $capturado = new class
        {
            public string $prompt = '';
        };
        $this->vincularProveedorIA($this->cartaMockLarga(), $capturado);

        $ofertaIngles = $this->crearOfertaDePrueba('en', [
            'idioma' => 'en',
            'titulo' => 'Senior Backend Engineer',
        ]);

        $this->postJson('/api/cartas/borrador', [
            'id_oferta' => $ofertaIngles->id_oferta,
        ])->assertOk()
            ->assertJsonPath('data.parametros_ia.idioma', 'auto')
            ->assertJsonPath('data.parametros_ia.longitud', 'media');

        $this->assertStringContainsString('inglés profesional (English)', $capturado->prompt);
    }

    public function test_borrador_rechaza_proyecto_ajeno(): void
    {
        $favio = Usuario::where('nombre_usuario', 'favio')->firstOrFail();
        $proyectoAjeno = Proyecto::create([
            'id_usuario' => $favio->id_usuario,
            'nombre' => 'Proyecto ajeno',
            'descripcion' => 'No pertenece a Lucía.',
        ]);

        $this->postJson('/api/cartas/borrador', [
            'id_oferta' => $this->oferta->id_oferta,
            'id_proyecto' => $proyectoAjeno->id_proyecto,
        ])->assertStatus(422)->assertJsonValidationErrors(['id_proyecto']);
    }

    public function test_borrador_usa_plantilla_de_respaldo_cuando_gemini_falla(): void
    {
        $this->vincularProveedorIAConFallo();
        $antes = CartaPresentacion::count();

        $res = $this->postJson('/api/cartas/borrador', [
            'id_oferta' => $this->oferta->id_oferta,
            'idioma' => 'en',
        ]);

        $res->assertOk()
            ->assertJsonPath('data.generada_con_ia', false)
            ->assertJsonPath('data.parametros_ia.idioma', 'en');
        $this->assertNotNull($res->json('data.advertencia'));
        $this->assertStringContainsString('Dear', $res->json('data.contenido'));
        $this->assertSame($antes, CartaPresentacion::count());
        $this->assertDatabaseHas('registros_errores', ['tipo' => 'ia']);
    }

    public function test_guardar_borrador_persiste_parametros_ia(): void
    {
        $res = $this->postJson('/api/cartas', [
            'titulo' => 'Carta para Backend',
            'contenido' => 'Contenido de prueba.',
            'id_oferta' => $this->oferta->id_oferta,
            'generada_con_ia' => true,
            'parametros_ia' => [
                'tono' => 'directo',
                'idioma' => 'en',
                'longitud' => 'corta',
                'enfasis' => 'tecnico',
                'id_proyecto' => null,
            ],
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.generada_con_ia', true)
            ->assertJsonPath('data.parametros_ia.tono', 'directo')
            ->assertJsonPath('data.parametros_ia.idioma', 'en')
            ->assertJsonPath('data.parametros_ia.longitud', 'corta')
            ->assertJsonPath('data.parametros_ia.enfasis', 'tecnico');

        $this->assertDatabaseHas('cartas_presentacion', [
            'id_carta' => $res->json('data.id_carta'),
            'generada_con_ia' => 1,
        ]);

        $this->getJson('/api/cartas')
            ->assertOk()
            ->assertJsonPath('data.0.parametros_ia.tono', 'directo');
    }

    public function test_refinar_genera_propuesta_sin_sobrescribir_y_respeta_propiedad(): void
    {
        $original = $this->cartaMockLarga();
        $carta = CartaPresentacion::create([
            'id_usuario' => $this->lucia->id_usuario,
            'id_oferta' => $this->oferta->id_oferta,
            'titulo' => 'Carta original',
            'contenido' => $original,
            'generada_con_ia' => true,
            'parametros_ia' => ['tono' => 'profesional', 'idioma' => 'auto', 'longitud' => 'media', 'enfasis' => 'equilibrado', 'id_proyecto' => null],
            'fecha_generacion' => now(),
            'fecha_edicion' => now(),
        ]);

        $mockCorta = $this->cartaMockCorta();
        $this->vincularProveedorIA($mockCorta);

        $res = $this->postJson("/api/cartas/{$carta->id_carta}/refinar", ['accion' => 'acortar']);

        $res->assertOk()
            ->assertJsonPath('data.contenido', $mockCorta)
            ->assertJsonPath('data.generada_con_ia', true)
            ->assertJsonPath('data.titulo', 'Carta original');
        $this->assertSame($original, $carta->fresh()->contenido);

        $this->postJson("/api/cartas/{$carta->id_carta}/refinar", ['accion' => 'invalida'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['accion']);

        $favio = Usuario::where('nombre_usuario', 'favio')->firstOrFail();
        Sanctum::actingAs($favio);
        $this->postJson("/api/cartas/{$carta->id_carta}/refinar", ['accion' => 'acortar'])
            ->assertForbidden();
    }

    public function test_refinar_mantiene_contenido_original_si_gemini_falla(): void
    {
        $original = $this->cartaMockLarga();
        $carta = CartaPresentacion::create([
            'id_usuario' => $this->lucia->id_usuario,
            'id_oferta' => $this->oferta->id_oferta,
            'titulo' => 'Carta original',
            'contenido' => $original,
            'generada_con_ia' => true,
            'fecha_generacion' => now(),
            'fecha_edicion' => now(),
        ]);

        $this->vincularProveedorIAConFallo();

        $res = $this->postJson("/api/cartas/{$carta->id_carta}/refinar", ['accion' => 'mas_tecnica']);

        $res->assertOk()
            ->assertJsonPath('data.generada_con_ia', false)
            ->assertJsonPath('data.contenido', $original);
        $this->assertNotNull($res->json('data.advertencia'));
    }

    public function test_actualizar_carta_puede_guardar_parametros_ia_tras_refinar(): void
    {
        $carta = CartaPresentacion::create([
            'id_usuario' => $this->lucia->id_usuario,
            'id_oferta' => $this->oferta->id_oferta,
            'titulo' => 'Carta manual',
            'contenido' => 'Texto manual inicial.',
            'generada_con_ia' => false,
            'fecha_generacion' => now(),
            'fecha_edicion' => now(),
        ]);

        $this->putJson("/api/cartas/{$carta->id_carta}", [
            'titulo' => 'Carta manual',
            'contenido' => 'Texto ajustado con IA.',
            'id_oferta' => $this->oferta->id_oferta,
            'generada_con_ia' => true,
            'parametros_ia' => [
                'tono' => 'cercano',
                'idioma' => 'es',
                'longitud' => 'media',
                'enfasis' => 'equilibrado',
            ],
        ])->assertOk()
            ->assertJsonPath('data.generada_con_ia', true)
            ->assertJsonPath('data.parametros_ia.tono', 'cercano')
            ->assertJsonPath('data.parametros_ia.idioma', 'es');

        $this->putJson("/api/cartas/{$carta->id_carta}", [
            'titulo' => 'Carta manual',
            'contenido' => 'Texto corregido a mano.',
            'id_oferta' => $this->oferta->id_oferta,
        ])->assertOk()
            ->assertJsonPath('data.generada_con_ia', true)
            ->assertJsonPath('data.parametros_ia.tono', 'cercano');
    }

    public function test_carta_generada_legacy_guarda_parametros(): void
    {
        $this->vincularProveedorIA($this->cartaMockLarga());

        $res = $this->postJson('/api/cartas/generar', [
            'id_oferta' => $this->oferta->id_oferta,
            'tono' => 'directo',
            'longitud' => 'corta',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.generada_con_ia', true)
            ->assertJsonPath('data.parametros_ia.tono', 'directo')
            ->assertJsonPath('data.parametros_ia.longitud', 'corta');

        $this->assertDatabaseHas('cartas_presentacion', [
            'id_carta' => $res->json('data.id_carta'),
            'generada_con_ia' => 1,
        ]);
    }
}
