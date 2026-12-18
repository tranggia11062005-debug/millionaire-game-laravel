<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Difficulty extends Model {protected $fillable=['level_name'];public function questions(){return $this->hasMany(Question::class);} }
