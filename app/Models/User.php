<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable { use HasApiTokens;protected $fillable=['name','username','phone','email','password','role','active'];protected $hidden=['password','remember_token'];protected function casts():array{return ['password'=>'hashed','email_verified_at'=>'datetime','active'=>'boolean'];}public function sessions(){return $this->hasMany(GameSession::class);} }
