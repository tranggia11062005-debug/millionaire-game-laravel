<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('safe_prize_amount')->default(0)->after('prize_amount');
            $table->timestamp('question_started_at')->nullable()->after('started_at');
            $table->unsignedSmallInteger('question_seconds')->default(30)->after('question_started_at');
            $table->string('end_reason', 30)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->dropColumn(['safe_prize_amount', 'question_started_at', 'question_seconds', 'end_reason']);
        });
    }
};
