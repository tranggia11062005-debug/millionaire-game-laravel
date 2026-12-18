<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GameSession extends Model { protected $fillable=['user_id','status','current_level','prize_amount','safe_prize_amount','question_started_at','question_seconds','end_reason','used_lifelines','started_at','finished_at']; protected $casts=['used_lifelines'=>'array','started_at'=>'datetime','question_started_at'=>'datetime','finished_at'=>'datetime']; public function user(){return $this->belongsTo(User::class);} public function questions(){return $this->hasMany(SessionQuestion::class,'session_id');} }
