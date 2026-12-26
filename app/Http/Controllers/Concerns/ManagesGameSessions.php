<?php

namespace App\Http\Controllers\Concerns;

use App\Models\{GameSession, GameSetting, Question, Prize, SessionQuestion, User};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Shared game-session rules used by web and API controllers. */
trait ManagesGameSessions
{
 private function createSession(User $user):GameSession
 {
  abort_unless($user->role==='PLAYER'&&$user->active,403,'Chỉ tài khoản người chơi đang hoạt động mới có thể bắt đầu ván.');
  $difficultyNames=['Dễ','Trung bình','Khó'];
  $prizes=Prize::where('deleted',false)->orderBy('current_level')->get()->keyBy('current_level');
  abort_unless($prizes->count()===15,409,'Cần cấu hình đủ 15 mốc tiền thưởng để bắt đầu.');
  $recentSessionIds=$user->sessions()->latest('id')->limit(5)->pluck('id');
  $appearances=$recentSessionIds->isEmpty()?collect():SessionQuestion::whereIn('session_id',$recentSessionIds)->selectRaw('question_id, count(*) as appearances')->groupBy('question_id')->pluck('appearances','question_id');
  $recentlyUsed=array_fill_keys($appearances->keys()->map(fn($id)=>(int)$id)->all(),true);
  $pools=[];
  foreach($difficultyNames as $difficulty){
   $pools[$difficulty]=Question::with(['answers'=>fn($query)=>$query->where('active',true)])
    ->where('active',true)->whereHas('difficulty',fn($query)=>$query->where('level_name',$difficulty))->get()
    ->filter(function($question){$answers=$question->answers;return $answers->count()>=2&&$answers->count()<=4&&$answers->where('is_correct',true)->count()===1;})
    ->shuffle()->sort(function($left,$right)use($recentlyUsed,$appearances){
     $leftKey=[isset($recentlyUsed[$left->id])?1:0,(int)($appearances[$left->id]??0)];
     $rightKey=[isset($recentlyUsed[$right->id])?1:0,(int)($appearances[$right->id]??0)];
     return $leftKey<=>$rightKey;
    })->take(5)->values();
   abort_if($pools[$difficulty]->count()<5,409,'Cần ít nhất 5 câu hỏi hợp lệ ở mức '.$difficulty.'.');
  }
  return DB::transaction(function()use($user,$pools,$prizes){
   $now=now();$data=['user_id'=>$user->id,'status'=>'IN_PROGRESS','current_level'=>1,'prize_amount'=>0,'used_lifelines'=>[],'started_at'=>$now];
   if(Schema::hasColumn('game_sessions','question_started_at')){$data['question_started_at']=$now;$data['question_seconds']=GameSetting::questionSeconds();$data['safe_prize_amount']=0;}
   $session=GameSession::create($data);$this->rememberTimerStart($session,$now);$level=0;
   foreach(['Dễ','Trung bình','Khó'] as $difficulty)foreach($pools[$difficulty] as $question){
    $level++;$answers=$question->answers->values();
    SessionQuestion::create(['session_id'=>$session->id,'question_id'=>$question->id,'level'=>$level,'prize_amount'=>$prizes[$level]->money,'content_snapshot'=>$question->content,'answers_snapshot'=>$answers->map(fn($answer)=>['id'=>$answer->id,'text'=>$answer->answer_text])->all(),'explanation_snapshot'=>$question->explanation,'correct_answer_id'=>$answers->firstWhere('is_correct',true)?->id]);
   }
   return $session;
  });
 }
 private function timerKey(GameSession $session):string{return 'game_timer_started_at_'.$session->id;}
 private function timeoutKey(GameSession $session):string{return 'game_timed_out_'.$session->id;}
 private function rememberTimedOut(GameSession $session):void{if(request()->hasSession())request()->session()->put($this->timeoutKey($session),true);}
 private function rememberTimerStart(GameSession $session,$startedAt):void{if(request()->hasSession())request()->session()->put($this->timerKey($session),(int)$startedAt->timestamp);}
 private function forgetTimerStart(GameSession $session):void{if(request()->hasSession())request()->session()->forget($this->timerKey($session));}
 private function timerStart(GameSession $session):Carbon{if($session->question_started_at)return $session->question_started_at;$timestamp=request()->hasSession()?request()->session()->get($this->timerKey($session)):null;if(!$timestamp){$timestamp=now()->timestamp;$this->rememberTimerStart($session,now());}return Carbon::createFromTimestamp((int)$timestamp);}
 private function expire(GameSession $session):bool{if($session->status!=='IN_PROGRESS')return false;if(Schema::hasColumn('session_questions','selected_answer_id')&&$session->questions()->where('level',$session->current_level)->whereNotNull('selected_answer_id')->exists())return false;$startedAt=$session->question_started_at;if(!$startedAt&&request()->hasSession()){$timestamp=request()->session()->get($this->timerKey($session));if($timestamp)$startedAt=Carbon::createFromTimestamp((int)$timestamp);}if(!$startedAt)return false;if(now()->lt($startedAt->copy()->addSeconds((int)($session->question_seconds?:30))))return false;$session->status='LOST';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='TIMEOUT';if(Schema::hasColumn('game_sessions','safe_prize_amount'))$session->prize_amount=$session->safe_prize_amount??0;$session->finished_at=now();$session->save();$this->rememberTimedOut($session);$this->forgetTimerStart($session);return true;}
 private function owned(GameSession $s){$actor=request()->user();$userId=$actor?->id;abort_unless($actor&&$actor->role==='PLAYER'&&$actor->active&&$s->user_id===$userId,403);}
 private function submitAnswer(GameSession $routeSession,int $questionId,int $answerId):array
 {
  return DB::transaction(function()use($routeSession,$questionId,$answerId){
   $session=GameSession::whereKey($routeSession->id)->lockForUpdate()->firstOrFail();
   $this->owned($session);
   if($this->expire($session))return ['expired'=>true,'session'=>$session];
   abort_unless($session->status==='IN_PROGRESS',409,'Phiên chơi đã kết thúc.');
   $question=$session->questions()->where('level',$session->current_level)->lockForUpdate()->firstOrFail();
   abort_unless((int)$question->id===$questionId,409,'Câu hỏi không còn là câu hiện tại.');
   abort_if(Schema::hasColumn('session_questions','selected_answer_id')&&$question->selected_answer_id!==null,409,'Câu hiện tại đã được trả lời.');
   abort_unless(collect($question->answers_snapshot)->contains(fn($answer)=>(int)$answer['id']===$answerId),422,'Đáp án không thuộc câu hỏi này.');
   if(Schema::hasColumn('session_questions','selected_answer_id')){$question->selected_answer_id=$answerId;$question->save();}
   $correct=$answerId===(int)$question->correct_answer_id;
   if($correct){
    $level=(int)$session->current_level;
    $session->prize_amount=(int)($question->prize_amount??Prize::where('current_level',$level)->where('deleted',false)->value('money')??$level*100000);
    if(in_array($level,[5,10],true)&&Schema::hasColumn('game_sessions','safe_prize_amount'))$session->safe_prize_amount=$session->prize_amount;
    if($level===15){$session->status='WON';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='COMPLETED';}
   }else{$session->status='LOST';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='WRONG_ANSWER';$session->prize_amount=$session->safe_prize_amount??0;}
   if($session->status!=='IN_PROGRESS'){$session->finished_at=now();$this->forgetTimerStart($session);}
   $session->save();
   return ['expired'=>false,'session'=>$session,'question'=>$question,'correct'=>$correct];
  });
 }
 private function advanceQuestion(GameSession $routeSession):GameSession
 {
  return DB::transaction(function()use($routeSession){
   $session=GameSession::whereKey($routeSession->id)->lockForUpdate()->firstOrFail();
   $this->owned($session);
   if($this->expire($session))abort(409,'Đã hết thời gian trả lời.');
   abort_unless($session->status==='IN_PROGRESS',409,'Phiên chơi đã kết thúc.');
   $question=$session->questions()->where('level',$session->current_level)->lockForUpdate()->firstOrFail();
   abort_unless(Schema::hasColumn('session_questions','selected_answer_id')&&$question->selected_answer_id!==null,409,'Cần trả lời câu hiện tại trước.');
   abort_unless($session->current_level<15,409,'Phiên chơi đã hoàn thành.');
   $session->current_level++;
   $startedAt=now();
   if(Schema::hasColumn('game_sessions','question_started_at'))$session->question_started_at=$startedAt;
   $session->save();
   $this->rememberTimerStart($session,$startedAt);
   return $session;
  });
 }
 private function stopSession(GameSession $routeSession):array
 {
  return DB::transaction(function()use($routeSession){
   $session=GameSession::whereKey($routeSession->id)->lockForUpdate()->firstOrFail();
   $this->owned($session);
   if($this->expire($session))return ['expired'=>true,'session'=>$session];
   abort_unless($session->status==='IN_PROGRESS',409,'Phiên chơi đã kết thúc.');
   $session->status='STOPPED';
   if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='PLAYER_STOP';
   $session->finished_at=now();
   $session->save();
   $this->forgetTimerStart($session);
   return ['expired'=>false,'session'=>$session];
  });
 }
 private function sessionPayload(GameSession $session):array
 {
  $current=$session->questions()->where('level',$session->current_level)->first();
  $correctCount=Schema::hasColumn('session_questions','selected_answer_id')
   ?$session->questions()->whereNotNull('selected_answer_id')->whereColumn('selected_answer_id','correct_answer_id')->count()
   :max(0,(int)$session->current_level-1);
  $status=['WON'=>'WIN','LOST'=>'LOSE','STOPPED'=>'STOP'][$session->status]??$session->status;
  return ['sessionId'=>$session->id,'userId'=>$session->user_id,'fullName'=>$session->user?->name,'username'=>$session->user?->username,'startTime'=>$session->started_at?->toISOString(),'endTime'=>$session->finished_at?->toISOString(),'status'=>$status,'currentLevel'=>(int)$session->current_level,'correctCount'=>(int)$correctCount,'totalMoney'=>(int)$session->prize_amount,'safeMoney'=>(int)($session->safe_prize_amount??0),'endReason'=>$session->end_reason,'answered'=>(bool)($current?->selected_answer_id),'questionStartedAt'=>$session->question_started_at?->toISOString(),'questionSeconds'=>(int)($session->question_seconds?:30)];
 }
 public function useLifeline(Request $request,GameSession $session){
  $this->owned($session);$data=$request->validate(['type'=>'required|in:FIFTY_FIFTY,AUDIENCE,PHONE,EXPERT']);
  return DB::transaction(function()use($session,$data){
   $game=GameSession::whereKey($session->id)->lockForUpdate()->firstOrFail();if($this->expire($game))return response()->json(['message'=>'Đã hết thời gian trả lời.','timeout'=>true],409);abort_unless($game->status==='IN_PROGRESS',409,'Quyền trợ giúp chỉ dùng khi phiên chơi đang diễn ra.');
   $type=$data['type'];$used=$game->used_lifelines??[];abort_if(isset($used[$type]),409,'Quyền trợ giúp này đã được sử dụng trong phiên.');
   $question=$game->questions()->where('level',$game->current_level)->firstOrFail();abort_if(Schema::hasColumn('session_questions','selected_answer_id')&&$question->selected_answer_id!==null,409,'Câu hiện tại đã được trả lời.');$answers=collect($question->answers_snapshot)->values();$correctId=(int)$question->correct_answer_id;
   abort_if($answers->count()<2||!$answers->contains(fn($answer)=>(int)$answer['id']===$correctId),409,'Câu hỏi chưa có đủ đáp án hợp lệ.');
   $result=[];
   if($type==='FIFTY_FIFTY'){abort_if($answers->count()<=2,409,'Câu hỏi đã chỉ còn hai lựa chọn.');$wrong=$answers->reject(fn($answer)=>(int)$answer['id']===$correctId)->pluck('id')->shuffle()->take($answers->count()-2)->map(fn($id)=>(int)$id)->values()->all();$result=['eliminatedAnswerIds'=>$wrong];}
   elseif($type==='AUDIENCE'){$votes=$answers->mapWithKeys(fn($answer)=>[(string)$answer['id']=>0])->all();for($i=0;$i<100;$i++){$pick=(random_int(0,1)===0)?$correctId:(int)$answers->random()['id'];$votes[(string)$pick]++;}$result=['votes'=>$votes];}
   else{$correct=$answers->first(fn($answer)=>(int)$answer['id']===$correctId);$suggested=$type==='EXPERT'||random_int(1,100)<=75?$correct:$answers->random();$result=['suggestedAnswerId'=>(int)$suggested['id'],'hint'=>$type==='EXPERT'&&filled($question->explanation_snapshot)?$question->explanation_snapshot:$suggested['text']];}
   $used[$type]=['level'=>(int)$question->level,'result'=>$result];$game->used_lifelines=$used;$game->save();
   return response()->json(['type'=>$type,'used'=>true,'level'=>(int)$question->level,'result'=>$result]);
  });
  }
 private function publicQuestion(GameSession $session){$q=$session->questions()->where('level',$session->current_level)->first();return $q?['questionId'=>$q->id,'level'=>(int)$q->level,'content'=>$q->content_snapshot,'answers'=>collect($q->answers_snapshot)->map(fn($answer)=>['answerId'=>(int)$answer['id'],'answerText'=>$answer['text']])->values()]:null;}

}
