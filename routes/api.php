<?php

use App\Http\Controllers\Api\FocusProfileController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\SongController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VaultController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // Users
    Route::get('/user', [UserController::class, 'show']);
    Route::get('/leaderboard', [UserController::class, 'leaderboard']);

    // Rooms
    Route::get('/rooms', [RoomController::class, 'index']);
    Route::post('/rooms', [RoomController::class, 'store']);
    Route::get('/rooms/{room}', [RoomController::class, 'show']);
    Route::post('/rooms/{room}/join', [RoomController::class, 'join']);
    Route::delete('/rooms/{room}/leave', [RoomController::class, 'leave']);

    // Sessions
    Route::post('/sessions/start', [SessionController::class, 'start']);
    Route::patch('/sessions/{session}/status', [SessionController::class, 'updateStatus']);
    Route::post('/sessions/{session}/end', [SessionController::class, 'end']);
    Route::get('/sessions/{session}/summary', [SessionController::class, 'summary']);

    // Songs & Focus
    Route::post('/songs/sync', [SongController::class, 'sync']);
    Route::get('/user/focus-profile', [FocusProfileController::class, 'show']);

    // Vault
    Route::get('/rooms/{room}/vault', [VaultController::class, 'index']);
    Route::post('/rooms/{room}/vault', [VaultController::class, 'store']);
});
