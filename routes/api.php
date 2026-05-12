<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\PartController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\PulseController;
use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AuthController;

// Public auth routes (no token required)
Route::prefix('v1/auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);
});

// Protected auth routes
Route::prefix('v1/auth')->middleware('auth:sanctum')->group(function () {
    Route::post('logout',       [AuthController::class, 'logout']);
    Route::get('me',            [AuthController::class, 'me']);
    Route::post('token/agent',  [AuthController::class, 'issueAgentToken']);
});

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {

    // Assets
    Route::get('assets',                    [AssetController::class, 'index']);
    Route::post('assets',                   [AssetController::class, 'store']);
    Route::get('assets/qr/{qrCode}',        [AssetController::class, 'findByQr']);
    Route::get('assets/{asset}',            [AssetController::class, 'show']);
    Route::patch('assets/{asset}',          [AssetController::class, 'update']);
    Route::get('assets/{asset}/parts',      [AssetController::class, 'currentParts']);
    Route::get('assets/{asset}/pulse',      [AssetController::class, 'pulse']);

    // Parts
    Route::get('parts',                     [PartController::class, 'index']);
    Route::post('parts',                    [PartController::class, 'store']);
    Route::get('parts/qr/{qrCode}',         [PartController::class, 'findByQr']);
    Route::get('parts/{part}',              [PartController::class, 'show']);
    Route::post('parts/{part}/install',     [PartController::class, 'install']);
    Route::post('parts/{part}/remove',      [PartController::class, 'remove']);

    // Consumable stock
    Route::get('stock',                     [StockController::class, 'index']);
    Route::post('stock',                    [StockController::class, 'store']);
    Route::patch('stock/{stock}',           [StockController::class, 'update']);
    Route::post('stock/{stock}/deploy',     [StockController::class, 'deploy']);

    // Pulse / audit log
    Route::get('pulse',                     [PulseController::class, 'index']);
    Route::get('pulse/{entityType}/{entityId}', [PulseController::class, 'forEntity']);

    // C# Auditor agent (separate token, no session)
    Route::post('agent/heartbeat',          [AgentController::class, 'heartbeat']);


});