<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 100)->nullable()->after('name');
            $table->string('phone', 30)->nullable()->after('email');
        });

        DB::table('users')->orderBy('id')->get(['id', 'name', 'email'])->each(function ($user) {
            $candidate = str($user->email)->before('@')->slug('_')->limit(80, '')->toString();
            $candidate = $candidate ?: 'player';
            $username = $candidate.'_'.$user->id;
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });

        Schema::table('session_questions', function (Blueprint $table) {
            $table->unsignedBigInteger('selected_answer_id')->nullable()->after('correct_answer_id');
        });
    }

    public function down(): void
    {
        Schema::table('session_questions', fn (Blueprint $table) => $table->dropColumn('selected_answer_id'));
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'phone']);
        });
    }
};
