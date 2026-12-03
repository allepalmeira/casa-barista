<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\StatusController;
use App\Http\Controllers\Api\V1\ProdutoController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Controllers\Api\V1\RecuperacaoSenhaController;

Route::prefix('v1')->group(function () {
    // APIs públicas existentes
    Route::get('/status', [StatusController::class, 'index']);
    Route::get('/produto', [ProdutoController::class, 'index']);

    // Login público com limite de tentativas
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    // Requer token Sanctum válido
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/perfil', [PerfilController::class, 'show']);
        Route::patch('/perfil', [PerfilController::class, 'update']);
    });

    // RECUPERAÇÃO DE SENHA - SOLICITAR CÓDIGO
    Route::post(
        '/auth/esqueci-senha',
        [RecuperacaoSenhaController::class, 'solicitar']
    )->middleware('throttle:rec-s');

    // RECUPERAÇÃO - VALIDAR CÓDIGO
    Route::post(
        '/auth/validar-codigo',
        [RecuperacaoSenhaController::class, 'validar']
    )->middleware('throttle:rec-v');

    // RECUPERAÇÃO - REDEFINIR SENHA
    Route::post(
        '/auth/redefinir-senha',
        [RecuperacaoSenhaController::class, 'redefinir']
    )->middleware('throttle:rec-r');
});
