<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;use Illuminate\Support\Facades\Hash;use Illuminate\Validation\ValidationException;use App\Models\User;
class ApiAuthController extends Controller {
 public function register(Request $r){$v=$r->validate(['name'=>'required|string|max:100','email'=>'required|email|unique:users','password'=>'required|string|min:8']);$u=User::create($v);$token=$u->createToken('game-client')->plainTextToken;return response()->json(['user'=>$u,'token'=>$token],201);}
 public function login(Request $r){$v=$r->validate(['email'=>'required|email','password'=>'required|string']);$u=User::where('email',$v['email'])->first();if(!$u||!Hash::check($v['password'],$u->password))throw ValidationException::withMessages(['email'=>'Thông tin đăng nhập không chính xác.']);return response()->json(['user'=>$u,'token'=>$u->createToken('game-client')->plainTextToken]);}
 public function me(Request $r){return response()->json($r->user());}
 public function logout(Request $r){$r->user()->currentAccessToken()->delete();return response()->json(['message'=>'Đăng xuất thành công.']);}
}
