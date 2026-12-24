<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Token-based authentication endpoints for API clients. */
class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'fullName' => 'required|string|max:100',
            'username' => 'required|string|min:3|max:50|regex:/^[A-Za-z0-9_]+$/|unique:users,username',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            'confirm' => 'required|string|same:password',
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
        $user = User::where('email', $data['login'])->orWhere('username', $data['login'])->first();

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
