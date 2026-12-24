<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\GameController;
use App\Models\GameSession;

Route::get('/', [GameController::class, 'home'])->name('home');
Route::view('/guide', 'guide');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login');
    Route::post('/login', [GameController::class, 'login']);
    Route::view('/register', 'auth.register');
    Route::post('/register', [GameController::class, 'register']);
});
Route::post('/logout', function () {
    auth()->logout(); request()->session()->invalidate(); request()->session()->regenerateToken(); return redirect('/');
})->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/lobby', [GameController::class, 'lobby']);
    Route::get('/profile', fn () => view('profile'));
    Route::post('/profile', function () {
        request()->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:users,email,'.auth()->id()]);
        auth()->user()->update(request()->only('name', 'email')); return back()->with('success', 'Đã cập nhật hồ sơ.');
    });
    Route::get('/history', function () { $sessions=auth()->user()->sessions()->latest()->paginate(10); return view('history', compact('sessions')); });
    Route::get('/history/{session}', function (GameSession $session) { abort_unless($session->user_id===auth()->id(),403); return view('history-detail',compact('session')); });
    Route::post('/game-sessions', [GameController::class, 'start']);
    Route::post('/game-sessions/{session}/lifelines', [GameController::class, 'useLifeline']);
    Route::get('/play/{session}', [GameController::class, 'play']);
    Route::post('/play/{session}', [GameController::class, 'answer']);
    Route::post('/play/{session}/next', [GameController::class, 'nextQuestion']);
    Route::post('/play/{session}/stop', [GameController::class, 'stop']);
    Route::post('/play/{session}/timeout', [GameController::class, 'timeout']);
    Route::get('/result/{session}', [GameController::class, 'result']);
    Route::get('/rankings', [GameController::class, 'rankings']);
});

Route::prefix('admin')->middleware(['auth'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard']);
    Route::get('/users', [AdminController::class, 'users']);
    Route::put('/users/{user}', [AdminController::class, 'updateUser']);
    Route::patch('/users/{user}/status', [AdminController::class, 'updateUserStatus']);
    Route::patch('/users/{user}/role', [AdminController::class, 'updateUserRole']);
    Route::get('/questions', [AdminController::class, 'questions']);
    Route::get('/questions/create', [AdminController::class, 'createQuestion']);
    Route::post('/questions', [AdminController::class, 'saveQuestion']);
    Route::get('/questions/{question}/edit', [AdminController::class, 'editQuestion']);
    Route::put('/questions/{question}', [AdminController::class, 'saveQuestion']);
    Route::delete('/questions/{question}', [AdminController::class, 'deactivateQuestion']);
    Route::get('/prizes', [AdminController::class, 'prizes']);
    Route::put('/prizes/{level}', [AdminController::class, 'updatePrize']);
    Route::get('/import', [AdminController::class, 'importForm']);
    Route::post('/import', [AdminController::class, 'importQuestions']);
    Route::get('/history', [AdminController::class, 'history']);
    Route::get('/history/{session}', [AdminController::class, 'historyDetail']);
});
