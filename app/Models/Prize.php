<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Prize extends Model { protected $table='prizes';protected $primaryKey='current_level';public $incrementing=false;public $timestamps=false;protected $fillable=['current_level','money','deleted'];protected $casts=['deleted'=>'boolean','money'=>'integer']; }
