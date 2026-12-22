<?php

use App\Http\Controllers\Api\AnalisisIAController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartaController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EnlaceController;
use App\Http\Controllers\Api\ExperienciaController;
use App\Http\Controllers\Api\FormacionController;
use App\Http\Controllers\Api\FuentePortalController;
use App\Http\Controllers\Api\HabilidadController;
use App\Http\Controllers\Api\IdiomaController;
use App\Http\Controllers\Api\IngestaController;
use App\Http\Controllers\Api\OfertaController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\PostulacionController;
use App\Http\Controllers\Api\ProyectoPortafolioController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('/registro', [AuthController::class, 'registro']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    // Módulo 1: Autenticación y Perfil Profesional
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/perfil', [PerfilController::class, 'show']);
    Route::put('/perfil', [PerfilController::class, 'update']);
    Route::get('/perfil/exportar-cv', [PerfilController::class, 'exportarCv']);

    Route::get('/perfil/enlaces', [EnlaceController::class, 'index']);
    Route::post('/perfil/enlaces', [EnlaceController::class, 'store']);
    Route::get('/perfil/enlaces/{enlace}', [EnlaceController::class, 'show']);
    Route::put('/perfil/enlaces/{enlace}', [EnlaceController::class, 'update']);
    Route::delete('/perfil/enlaces/{enlace}', [EnlaceController::class, 'destroy']);

    Route::get('/perfil/formaciones', [FormacionController::class, 'index']);
    Route::post('/perfil/formaciones', [FormacionController::class, 'store']);
    Route::get('/perfil/formaciones/{formacion}', [FormacionController::class, 'show']);
    Route::put('/perfil/formaciones/{formacion}', [FormacionController::class, 'update']);
    Route::delete('/perfil/formaciones/{formacion}', [FormacionController::class, 'destroy']);

    Route::get('/perfil/experiencias', [ExperienciaController::class, 'index']);
    Route::post('/perfil/experiencias', [ExperienciaController::class, 'store']);
    Route::get('/perfil/experiencias/{experiencia}', [ExperienciaController::class, 'show']);
    Route::put('/perfil/experiencias/{experiencia}', [ExperienciaController::class, 'update']);
    Route::delete('/perfil/experiencias/{experiencia}', [ExperienciaController::class, 'destroy']);

    Route::get('/habilidades', [HabilidadController::class, 'index']);
    Route::put('/perfil/habilidades', [HabilidadController::class, 'sincronizar']);

    Route::get('/idiomas', [IdiomaController::class, 'index']);
    Route::put('/perfil/idiomas', [IdiomaController::class, 'sincronizar']);

    // RF-04: Portafolio de Proyectos
    Route::get('/perfil/proyectos', [ProyectoPortafolioController::class, 'index']);
    Route::post('/perfil/proyectos', [ProyectoPortafolioController::class, 'store']);
    Route::put('/perfil/proyectos/{proyecto}', [ProyectoPortafolioController::class, 'update']);
    Route::delete('/perfil/proyectos/{proyecto}', [ProyectoPortafolioController::class, 'destroy']);

    // Módulo 2: Catálogo de Fuentes, Ingesta Firecrawl y Monitoreo (RF-05 a RF-10)
    Route::get('/fuentes', [FuentePortalController::class, 'index']);
    Route::post('/fuentes', [FuentePortalController::class, 'store']);
    Route::put('/fuentes/{fuente}', [FuentePortalController::class, 'update']);
    Route::delete('/fuentes/{fuente}', [FuentePortalController::class, 'destroy']);

    Route::post('/ingesta/url', [IngestaController::class, 'ingerirUrl']);
    Route::post('/ingesta/ejecutar', [IngestaController::class, 'ejecutarFuentes']);
    Route::get('/monitoreo/tareas', [IngestaController::class, 'tareas']);
    Route::get('/monitoreo/errores', [IngestaController::class, 'errores']);
    Route::patch('/monitoreo/errores/{error}/resolver', [IngestaController::class, 'resolverError']);

    // Módulo 3: Ofertas Laborales y Motor de IA (RF-11 a RF-14, RF-16, RF-18)
    Route::get('/ofertas', [OfertaController::class, 'index']);
    Route::get('/ofertas/{oferta}', [OfertaController::class, 'show']);
    Route::post('/ofertas/{oferta}/extraer-skills', [OfertaController::class, 'extraerSkills']);
    Route::post('/ofertas/{oferta}/afinidad', [AnalisisIAController::class, 'analizarAfinidad']);

    // Módulo 4: Generación y Gestión de Cartas de Presentación (RF-15, RF-17)
    Route::get('/cartas', [CartaController::class, 'index']);
    Route::post('/cartas/generar', [CartaController::class, 'generar']);
    Route::post('/cartas/borrador', [CartaController::class, 'generarBorrador']);
    Route::post('/cartas/{carta}/refinar', [CartaController::class, 'refinar']);
    Route::post('/cartas', [CartaController::class, 'store']);
    Route::put('/cartas/{carta}', [CartaController::class, 'update']);
    Route::delete('/cartas/{carta}', [CartaController::class, 'destroy']);

    // Módulo 5: Postulaciones, Kanban y Dashboard Analítico (RF-19 a RF-24)
    Route::get('/postulaciones', [PostulacionController::class, 'index']);
    Route::post('/postulaciones', [PostulacionController::class, 'store']);
    Route::patch('/postulaciones/{postulacion}/estado', [PostulacionController::class, 'actualizarEstado']);
    Route::delete('/postulaciones/{postulacion}', [PostulacionController::class, 'destroy']);
    Route::get('/kanban', [PostulacionController::class, 'kanban']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Asistente tradicional de búsqueda de empleo (sin LLM)
    Route::post('/chatbot/mensaje', [ChatbotController::class, 'mensaje']);
});
