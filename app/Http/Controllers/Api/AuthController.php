<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/** Token-based authentication endpoints for API clients. */
class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'fullName' => 'required|string|max:100',
            'username' => 'required|string|min:3|max:50|regex:/^[A-Za-z0-9_]+$/|unique:users,username',
            'email' => ['required', 'email', 'max:255', 'regex:/^[^@\s]+@gmail\.com$/', 'unique:users,email'],
            'password' => ['required', 'string', PasswordRule::min(8)->mixedCase(), 'regex:/[^\p{L}\p{M}\p{N}\s]/u'],
            'confirm' => 'required|string|same:password',
        ], [
            'email.required' => 'Vui lòng nhập email có đuôi @gmail.com.',
            'email.email' => 'Vui lòng nhập địa chỉ email hợp lệ có đuôi @gmail.com.',
            'email.regex' => 'Email phải sử dụng đuôi @gmail.com.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.mixed' => 'Mật khẩu phải có ít nhất một chữ hoa và một chữ thường.',
            'password.regex' => 'Mật khẩu phải có ít nhất một ký tự đặc biệt.',
        ]);

        $user = User::create([
            'name' => $data['fullName'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'PLAYER',
            'active' => true,
        ]);

        return response()->json(['user' => $this->userPayload($user)], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);
        $login = trim($data['login']);
        $user = User::where('email', strtolower($login))->orWhere('username', $login)->first();

        if (! $user || ! $user->active || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Thông tin đăng nhập không chính xác.']);
        }

        $token = $user->createToken('game-client')->plainTextToken;

        return response()->json(['user' => $this->userPayload($user), 'accessToken' => $token]);
    }

    public function me(Request $request)
    {
        return response()->json($this->userPayload($request->user()));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Đăng xuất thành công.']);
    }

    private function userPayload(User $user): array
    {
        return [
            'userId' => $user->id,
            'fullName' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
        ];
    }
}
