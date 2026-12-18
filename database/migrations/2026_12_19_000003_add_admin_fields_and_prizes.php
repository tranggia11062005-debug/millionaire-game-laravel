<?php
use Illuminate\Database\Migrations\Migration;use Illuminate\Database\Schema\Blueprint;use Illuminate\Support\Facades\Schema;
return new class extends Migration {public function up():void{Schema::table('users',function(Blueprint $t){$t->boolean('active')->default(true)->after('role');});Schema::create('prizes',function(Blueprint $t){$t->unsignedTinyInteger('current_level')->primary();$t->unsignedBigInteger('money');$t->boolean('deleted')->default(false);});}public function down():void{Schema::dropIfExists('prizes');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('active'));}};
