<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FixedDepositApiController;
use App\Http\Controllers\Api\V1\PortfolioApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/portfolio/summary', [PortfolioApiController::class, 'summary']);
        Route::get('/portfolio/advisor', [PortfolioApiController::class, 'advisor']);
        Route::get('/portfolio/statement.pdf', [PortfolioApiController::class, 'downloadStatementPdf']);

        // Clients list for Admin dropdown
        Route::get('/clients', [FixedDepositApiController::class, 'clients']);

        //Route::apiResource('fds', FixedDepositApiController::class);
        //Route::post('/fds/preview', [FixedDepositApiController::class, 'preview']);
        Route::get('/fds', [FixedDepositApiController::class, 'index']);
        Route::post('/fds/preview', [FixedDepositApiController::class, 'preview']);
        Route::post('/fds', [FixedDepositApiController::class, 'store']);
        Route::put('/fds/{fixedDeposit}', [FixedDepositApiController::class, 'update']);
        Route::delete('/fds/{fixedDeposit}', [FixedDepositApiController::class, 'destroy']);
    });
});