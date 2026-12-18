<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Question extends Model {protected $fillable=['content','difficulty_id','category','explanation','active'];protected $casts=['active'=>'boolean'];public function answers(){return $this->hasMany(Answer::class);}public function difficulty(){return $this->belongsTo(Difficulty::class);} }
