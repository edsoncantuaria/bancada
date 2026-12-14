<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrdemServicoController;
use Illuminate\Support\Facades\Route;

/* API do app móvel (Flutter). Token Bearer próprio, ver ApiToken. */
Route::prefix('v1')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('api.token')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/os', [OrdemServicoController::class, 'index']);
        Route::post('/os', [OrdemServicoController::class, 'store']);
        Route::get('/os/{ordemServico}', [OrdemServicoController::class, 'show']);
        Route::post('/os/{ordemServico}/status', [OrdemServicoController::class, 'transicionar']);
        Route::post('/os/{ordemServico}/fotos', [OrdemServicoController::class, 'fotoStore']);
        Route::get('/fotos/{foto}', [OrdemServicoController::class, 'fotoShow']);
    });
});
