<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Events\PasswordReset;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\GameController;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

Route::get('/', [GameController::class, 'home'])->name('home');
Route::view('/guide', 'guide');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [GameController::class, 'login']);
    Route::view('/register', 'auth.register');
    Route::post('/register', [GameController::class, 'register']);
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', function (Request $request) {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));

        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            return back()->with('success', 'Nếu email tồn tại trong hệ thống, bạn sẽ nhận được hướng dẫn khôi phục.');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Vui lòng chờ trước khi yêu cầu liên kết khôi phục mới.']);
        }

        return back()->withErrors(['email' => __($status)]);
    });
    Route::get('/reset-password/{token}', fn (Request $request, string $token) => view('auth.reset-password', [
        'token' => $token,
        'email' => $request->query('email'),
    ]))->name('password.reset');
    Route::post('/reset-password', function (Request $request) {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();
            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect('/login')->with('success', 'Mật khẩu đã được cập nhật. Vui lòng đăng nhập.');
        }

        return back()->withErrors(['email' => __($status)]);
    })->name('password.update');
});
Route::post('/logout', function () {
    auth()->logout(); request()->session()->invalidate(); request()->session()->regenerateToken(); return redirect('/');
})->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/lobby', [GameController::class, 'lobby']);
    Route::get('/profile', fn () => view('profile'));
    Route::post('/profile', function () {
        $data=request()->validate([
            'name'=>'required|string|max:100',
            'username'=>'required|string|max:100|regex:/^[A-Za-z0-9_]+$/|unique:users,username,'.auth()->id(),
            'email'=>'required|email|max:255|unique:users,email,'.auth()->id(),
            'phone'=>'nullable|string|max:30',
        ]);
        auth()->user()->update($data);
        return back()->with('success','Đã cập nhật hồ sơ.');
    });
    Route::post('/profile/password', function () {
        request()->validate([
            'current_password'=>'required|current_password',
            'password'=>'required|string|min:8|confirmed',
        ]);
        auth()->user()->update(['password'=>Hash::make(request('password'))]);
        return back()->with('success','Đã đổi mật khẩu.');
    });
    Route::post('/profile/avatar', function () {
        request()->validate(['avatar'=>'required|image|max:2048']);
        $user=auth()->user();
        if($user->avatar)Storage::disk('public')->delete($user->avatar);
        $path=request()->file('avatar')->store('avatars','public');
        $user->update(['avatar'=>$path]);
        return back()->with('success','Đã cập nhật ảnh đại diện.');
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
    Route::get('/reports', [AdminController::class, 'reports']);
    Route::get('/reports/export', [AdminController::class, 'exportReports']);
    Route::get('/settings', [AdminController::class, 'settings']);
    Route::post('/settings', [AdminController::class, 'updateSettings']);
    Route::post('/settings/reset', [AdminController::class, 'resetSettings']);
});
