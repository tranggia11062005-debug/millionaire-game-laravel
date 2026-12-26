<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameSetting extends Model
{
    protected $table = 'game_settings';
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $timestamps = false;
    protected $fillable = ['question_seconds'];

    public static function questionSeconds(): int
    {
        return (int) (static::query()->whereKey(1)->value('question_seconds') ?: 30);
    }
}
