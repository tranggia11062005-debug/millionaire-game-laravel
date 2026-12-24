<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SessionQuestion extends Model { protected $fillable=['session_id','question_id','level','prize_amount','content_snapshot','answers_snapshot','explanation_snapshot','correct_answer_id','selected_answer_id']; protected $casts=['answers_snapshot'=>'array']; }
