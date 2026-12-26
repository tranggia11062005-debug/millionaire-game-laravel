<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('game_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedSmallInteger('question_seconds')->default(30);
        });

        DB::table('game_settings')->insert(['id' => 1, 'question_seconds' => 30]);
    }

    public function down(): void
    {
        Schema::dropIfExists('game_settings');
    }
};
