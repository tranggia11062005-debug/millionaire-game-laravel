<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GameSession extends Model { protected $fillable=['user_id','status','current_level','prize_amount','used_lifelines','started_at','finished_at']; protected $casts=['used_lifelines'=>'array','started_at'=>'datetime','finished_at'=>'datetime']; public function user(){return $this->belongsTo(User::class);} public function questions(){return $this->hasMany(SessionQuestion::class,'session_id');} }
