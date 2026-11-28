<?php

use App\Http\Controllers\Api\V1\AuthController as ApiAuthController;
use App\Http\Controllers\Api\V1\CategoryController as ApiCategoryController;
use App\Http\Controllers\Api\V1\DestinationController as ApiDestinationController;
use App\Http\Controllers\Api\V1\GuideController as ApiGuideController;
use App\Http\Controllers\Api\V1\SchemaController as ApiSchemaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['throttle:api'])->group(function () {
    // Autenticação da API com Sanctum
    Route::post('/login', [ApiAuthController::class, 'login'])->name('api.v1.login');
    Route::middleware('auth:sanctum')->post('/logout', [ApiAuthController::class, 'logout'])->name('api.v1.logout');

    // Destinos e cidades com meteorologia
    Route::get('/destinations', [ApiDestinationController::class, 'index'])->name('api.v1.destinations.index');
    Route::get('/destinations/{slug}', [ApiDestinationController::class, 'show'])->name('api.v1.destinations.show');

    // Categorias
    Route::get('/categories', [ApiCategoryController::class, 'index'])->name('api.v1.categories.index');

    // Guias públicos
    Route::get('/guides', [ApiGuideController::class, 'index'])->name('api.v1.guides.index');
    Route::get('/guides/{id}', [ApiGuideController::class, 'show'])->name('api.v1.guides.show');

    // Ações protegidas por token Bearer (editores e administradores)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/guides', [ApiGuideController::class, 'store'])->name('api.v1.guides.store');
        Route::patch('/guides/{id}', [ApiGuideController::class, 'update'])->name('api.v1.guides.update');
        Route::delete('/guides/{id}', [ApiGuideController::class, 'destroy'])->name('api.v1.guides.destroy');
    });

    // Demonstração e validação contra o JSON Schema
    Route::post('/validate-guide-schema', [ApiSchemaController::class, 'validatePayload'])
        ->name('api.v1.schema.validate');
});
