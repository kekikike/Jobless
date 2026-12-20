<?php

namespace Tests\Feature;

use App\Models\Habilidad;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_chatbot_requiere_autenticacion_y_valida_mensaje(): void
    {
        $this->postJson('/api/chatbot/mensaje', ['mensaje' => 'hola'])
            ->assertStatus(401);

        $lucia = Usuario::where('nombre_usuario', 'lucia')->firstOrFail();
        Sanctum::actingAs($lucia);

        $this->postJson('/api/chatbot/mensaje', ['mensaje' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mensaje']);
    }

    public function test_chatbot_recomienda_empleos_segun_habilidades_y_filtra_por_tecnologia_y_modalidad(): void
    {
        $lucia = Usuario::where('nombre_usuario', 'lucia')->firstOrFail();
        Sanctum::actingAs($lucia);

        $laravel = Habilidad::where('nombre', 'Laravel')->firstOrFail();
        $vue = Habilidad::where('nombre', 'Vue.js')->firstOrFail();

        $this->putJson('/api/perfil/habilidades', [
            'habilidades' => [
                ['id_habilidad' => $laravel->id_habilidad, 'nivel' => 'avanzado', 'anios_experiencia' => 2.5],
                ['id_habilidad' => $vue->id_habilidad, 'nivel' => 'intermedio', 'anios_experiencia' => 2.0],
            ],
        ])->assertOk();

        // Recomendación por habilidades
        $rec = $this->postJson('/api/chatbot/mensaje', [
            'mensaje' => '¿Qué empleos encajan con mis habilidades?',
        ])->assertOk()
            ->assertJsonPath('data.intencion', 'recomendacion_habilidades');

        $ofertas = $rec->json('data.ofertas');
        $this->assertNotEmpty($ofertas);
        $this->assertGreaterThan(0, $ofertas[0]['afinidad']);

        // Búsqueda por tecnología
        $tech = $this->postJson('/api/chatbot/mensaje', [
            'mensaje' => 'Busco vacantes con Python',
        ])->assertOk()
            ->assertJsonPath('data.intencion', 'busqueda_tecnologia');

        $this->assertNotEmpty($tech->json('data.ofertas'));

        // Filtro por modalidad
        $remoto = $this->postJson('/api/chatbot/mensaje', [
            'mensaje' => 'Muéstrame ofertas remotas',
        ])->assertOk()
            ->assertJsonPath('data.intencion', 'filtro_modalidad');

        foreach ($remoto->json('data.ofertas') as $oferta) {
            $this->assertSame('remoto', $oferta['modalidad']);
        }

        // Brechas de mercado
        $this->postJson('/api/chatbot/mensaje', [
            'mensaje' => '¿Qué tecnologías me falta aprender?',
        ])->assertOk()
            ->assertJsonPath('data.intencion', 'brechas_mercado');
    }
}
