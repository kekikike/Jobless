<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EnlaceController;
use App\Http\Controllers\Api\ExperienciaController;
use App\Http\Controllers\Api\FormacionController;
use App\Http\Controllers\Api\HabilidadController;
use App\Http\Controllers\Api\PerfilController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('/registro', [AuthController::class, 'registro']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/perfil', [PerfilController::class, 'show']);
    Route::put('/perfil', [PerfilController::class, 'update']);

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
});
