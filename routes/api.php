<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GameController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/questions', [GameController::class, 'apiQuestions']);
Route::get('/prizes', [GameController::class, 'prizes']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::post('/game-sessions', [GameController::class, 'apiStart']);
    Route::get('/game-sessions/{session}', [GameController::class, 'apiCurrent']);
    Route::get('/game-sessions/{session}/current-question', [GameController::class, 'currentQuestion']);
    Route::post('/game-sessions/{session}/submit-answer', [GameController::class, 'apiAnswer']);
    Route::post('/game-sessions/{session}/next-question', [GameController::class, 'nextQuestion']);
    Route::get('/game-sessions/{session}/answers', [GameController::class, 'answerHistory']);
    Route::get('/game-sessions/{session}/lifelines', [GameController::class, 'lifelines']);
    Route::post('/game-sessions/{session}/lifelines/{type}', [GameController::class, 'useNamedLifeline']);
    Route::post('/game-sessions/{session}/lifelines', [GameController::class, 'useLifeline']);
    Route::post('/game-sessions/{session}/stop', [GameController::class, 'apiStop']);
    Route::get('/game-sessions/{session}/result', [GameController::class, 'apiResult']);
    Route::get('/game-history', [GameController::class, 'history']);
    Route::get('/game-history/{session}', [GameController::class, 'historyDetail']);
});
