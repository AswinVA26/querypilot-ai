<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\QueryController;
use App\Http\Controllers\Api\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/workspaces', [WorkspaceController::class, 'index']);
    Route::post('/workspaces', [WorkspaceController::class, 'store']);
    Route::get('/workspaces/{workspace}', [WorkspaceController::class, 'show']);

    Route::get('/workspaces/{workspace}/schema', [QueryController::class, 'schema']);
    Route::post('/workspaces/{workspace}/ask', [QueryController::class, 'ask']);
    Route::get('/workspaces/{workspace}/queries', [QueryController::class, 'history']);
    Route::post('/workspaces/{workspace}/queries/{query}/execute', [QueryController::class, 'execute']);

    Route::get('/workspaces/{workspace}/dashboards', [DashboardController::class, 'index']);
    Route::post('/workspaces/{workspace}/dashboards', [DashboardController::class, 'store']);
    Route::post('/workspaces/{workspace}/dashboards/{dashboard}/widgets', [DashboardController::class, 'addWidget']);
});
