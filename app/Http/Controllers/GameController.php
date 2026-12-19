<?php
namespace App\Http\Controllers;
use App\Models\{Answer,GameSession,Prize,Question,SessionQuestion,User};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class GameController extends Controller
{
 public function home(){return view('home');}
 public function register(Request $r){$data=$r->validate(['name'=>'required|string|max:100','email'=>'required|email|unique:users','password'=>'required|string|min:8|confirmed']);$u=User::create($data);auth()->login($u);return redirect('/lobby');}
 public function login(Request $r){$r->validate(['email'=>'required|email','password'=>'required']);if(auth()->attempt($r->only('email','password')+['active'=>true],$r->boolean('remember'))){$r->session()->regenerate();return redirect()->intended(auth()->user()->role==='ADMIN'?'/admin':'/lobby');}return back()->withErrors(['email'=>'Thông tin đăng nhập không chính xác.']);}
 public function start(){return redirect('/play/'.$this->createSession(auth()->user())->id);}
 private function createSession(User $user):GameSession
 {
  $groups=Question::with('answers')->where('active',true)->inRandomOrder()->get()->groupBy('difficulty_id');
  abort_if($groups->count()<3||$groups->min(fn($group)=>$group->count())<5,422,'Cần ít nhất 5 câu hỏi cho mỗi mức độ.');
  return DB::transaction(function()use($user,$groups){
   $now=now();$data=['user_id'=>$user->id,'status'=>'IN_PROGRESS','current_level'=>1,'prize_amount'=>0,'used_lifelines'=>[],'started_at'=>$now];
   if(Schema::hasColumn('game_sessions','question_started_at')){$data['question_started_at']=$now;$data['question_seconds']=30;$data['safe_prize_amount']=0;}
   $session=GameSession::create($data);$this->rememberTimerStart($session,$now);$level=0;
   foreach($groups->take(3) as $pool)foreach($pool->shuffle()->take(5) as $question){$level++;$answers=$question->answers->where('active',true)->values();SessionQuestion::create(['session_id'=>$session->id,'question_id'=>$question->id,'level'=>$level,'content_snapshot'=>$question->content,'answers_snapshot'=>$answers->map(fn($a)=>['id'=>$a->id,'text'=>$a->answer_text])->all(),'explanation_snapshot'=>$question->explanation,'correct_answer_id'=>$answers->firstWhere('is_correct',true)?->id]);}
   return $session;
  });
 }
 public function play(GameSession $session)
 {
  $this->owned($session);
  if($this->expire($session))return redirect('/result/'.$session->id)->with('error','Hết thời gian trả lời.');
  if($session->status!=='IN_PROGRESS')return redirect('/result/'.$session->id);
  $timerStartedAt=$this->timerStart($session);
  if(Schema::hasColumn('game_sessions','question_started_at')&&!$session->question_started_at){$session->question_started_at=$timerStartedAt;$session->question_seconds=30;$session->save();}
  $sq=$session->questions()->where('level',$session->current_level)->first();
  $prizes=Prize::where('deleted',false)->orderBy('current_level')->get();
  return view('play',compact('session','sq','prizes','timerStartedAt'));
 }
 public function answer(Request $request, GameSession $session)
 {
  $this->owned($session);
  if($this->expire($session))return redirect('/result/'.$session->id)->with('error','Hết thời gian trả lời.');
  abort_unless($session->status==='IN_PROGRESS',409,'Phiên chơi đã kết thúc.');
  $data=$request->validate(['answer_id'=>'required|integer']);
  $question=$session->questions()->where('level',$session->current_level)->firstOrFail();
  abort_unless(collect($question->answers_snapshot)->contains(fn($answer)=>(int)$answer['id']===(int)$data['answer_id']),422,'Đáp án không thuộc câu hỏi này.');
  if(Schema::hasColumn('session_questions','selected_answer_id')){$question->selected_answer_id=(int)$data['answer_id'];$question->save();}
  $correct=(int)$data['answer_id']===(int)$question->correct_answer_id;
  if($correct){
   $level=$session->current_level;$session->prize_amount=(int)(Prize::where('current_level',$level)->where('deleted',false)->value('money')??$level*100000);
   if(in_array($level,[5,10],true)&&Schema::hasColumn('game_sessions','safe_prize_amount'))$session->safe_prize_amount=$session->prize_amount;
   $session->current_level++;
   if($session->current_level>15){$session->status='WON';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='COMPLETED';$this->forgetTimerStart($session);}
   else{$nextStarted=now();$this->rememberTimerStart($session,$nextStarted);if(Schema::hasColumn('game_sessions','question_started_at'))$session->question_started_at=$nextStarted;}
  }else{$session->status='LOST';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='WRONG_ANSWER';$session->prize_amount=$session->safe_prize_amount??0;$this->forgetTimerStart($session);}
  if($session->status!=='IN_PROGRESS')$session->finished_at=now();$session->save();
  return redirect($session->status==='IN_PROGRESS'?'/play/'.$session->id:'/result/'.$session->id)->with($correct?'success':'error',$correct?'Chính xác!':'Chưa chính xác. '.$question->explanation_snapshot);
 }
 public function stop(GameSession $session){$this->owned($session);if($this->expire($session))return redirect('/result/'.$session->id)->with('error','Hết thời gian trả lời.');abort_unless($session->status==='IN_PROGRESS',409,'Phiên chơi đã kết thúc.');$session->status='STOPPED';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='PLAYER_STOP';$session->finished_at=now();$session->save();$this->forgetTimerStart($session);return redirect('/result/'.$session->id);}
 public function timeout(GameSession $session){$this->owned($session);if($session->status!=='IN_PROGRESS')return redirect('/result/'.$session->id);if(!$this->expire($session)){$session->status='LOST';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='TIMEOUT';if(Schema::hasColumn('game_sessions','safe_prize_amount'))$session->prize_amount=$session->safe_prize_amount??0;$session->finished_at=now();$session->save();$this->rememberTimedOut($session);$this->forgetTimerStart($session);}return redirect('/result/'.$session->id)->with('error','Hết thời gian trả lời.');}
 private function timerKey(GameSession $session):string{return 'game_timer_started_at_'.$session->id;}
 private function timeoutKey(GameSession $session):string{return 'game_timed_out_'.$session->id;}
 private function rememberTimedOut(GameSession $session):void{if(request()->hasSession())request()->session()->put($this->timeoutKey($session),true);}
 private function rememberTimerStart(GameSession $session,$startedAt):void{if(request()->hasSession())request()->session()->put($this->timerKey($session),(int)$startedAt->timestamp);}
 private function forgetTimerStart(GameSession $session):void{if(request()->hasSession())request()->session()->forget($this->timerKey($session));}
 private function timerStart(GameSession $session):Carbon{if($session->question_started_at)return $session->question_started_at;$timestamp=request()->hasSession()?request()->session()->get($this->timerKey($session)):null;if(!$timestamp){$timestamp=now()->timestamp;$this->rememberTimerStart($session,now());}return Carbon::createFromTimestamp((int)$timestamp);}
 private function expire(GameSession $session):bool{if($session->status!=='IN_PROGRESS')return false;$startedAt=$session->question_started_at;if(!$startedAt&&request()->hasSession()){$timestamp=request()->session()->get($this->timerKey($session));if($timestamp)$startedAt=Carbon::createFromTimestamp((int)$timestamp);}if(!$startedAt)return false;if(now()->lt($startedAt->copy()->addSeconds((int)($session->question_seconds?:30))))return false;$session->status='LOST';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='TIMEOUT';if(Schema::hasColumn('game_sessions','safe_prize_amount'))$session->prize_amount=$session->safe_prize_amount??0;$session->finished_at=now();$session->save();$this->rememberTimedOut($session);$this->forgetTimerStart($session);return true;}
 public function result(GameSession $session){$this->owned($session);$timedOut=$session->end_reason==='TIMEOUT'||(request()->hasSession()&&request()->session()->get($this->timeoutKey($session),false));return view('result',compact('session','timedOut'));}
 public function rankings(){ $rows=GameSession::with('user')->whereIn('status',['WON','STOPPED'])->orderByDesc('prize_amount')->limit(50)->get();return view('rankings',compact('rows'));}
 private function owned(GameSession $s){$userId=auth()->id()??request()->user()?->id;abort_unless($s->user_id===$userId,403);}
 public function useLifeline(Request $request,GameSession $session){
  $this->owned($session);$data=$request->validate(['type'=>'required|in:FIFTY_FIFTY,AUDIENCE,PHONE,EXPERT']);
  return DB::transaction(function()use($session,$data){
   $game=GameSession::whereKey($session->id)->lockForUpdate()->firstOrFail();if($this->expire($game))return response()->json(['message'=>'Đã hết thời gian trả lời.','timeout'=>true],409);abort_unless($game->status==='IN_PROGRESS',409,'Quyền trợ giúp chỉ dùng khi phiên chơi đang diễn ra.');
   $type=$data['type'];$used=$game->used_lifelines??[];abort_if(isset($used[$type]),409,'Quyền trợ giúp này đã được sử dụng trong phiên.');
   $question=$game->questions()->where('level',$game->current_level)->firstOrFail();$answers=collect($question->answers_snapshot)->values();$correctId=(int)$question->correct_answer_id;
   abort_if($answers->count()<2||!$answers->contains(fn($answer)=>(int)$answer['id']===$correctId),409,'Câu hỏi chưa có đủ đáp án hợp lệ.');
   $result=[];
   if($type==='FIFTY_FIFTY'){$wrong=$answers->reject(fn($answer)=>(int)$answer['id']===$correctId)->pluck('id')->shuffle()->take(max(0,$answers->count()-2))->map(fn($id)=>(int)$id)->values()->all();$result=['eliminatedAnswerIds'=>$wrong];}
   elseif($type==='AUDIENCE'){$votes=$answers->mapWithKeys(fn($answer)=>[(string)$answer['id']=>0])->all();for($i=0;$i<100;$i++){$pick=(random_int(0,1)===0)?$correctId:(int)$answers->random()['id'];$votes[(string)$pick]++;}$result=['votes'=>$votes];}
   else{$correct=$answers->first(fn($answer)=>(int)$answer['id']===$correctId);$suggested=$type==='EXPERT'||random_int(1,100)<=75?$correct:$answers->random();$result=['suggestedAnswerId'=>(int)$suggested['id'],'hint'=>$type==='EXPERT'&&filled($question->explanation_snapshot)?$question->explanation_snapshot:$suggested['text']];}
   $used[$type]=['level'=>(int)$question->level,'result'=>$result];$game->used_lifelines=$used;$game->save();
   return response()->json(['type'=>$type,'used'=>true,'level'=>(int)$question->level,'result'=>$result]);
  });
 } public function apiQuestions(Request $r){$q=Question::with(['answers'=>fn($a)=>$a->where('active',true)]);if($r->filled('search'))$q->where('content','like','%'.$r->search.'%');if($r->filled('difficultyId'))$q->where('difficulty_id',$r->difficultyId);$page=$q->paginate(min(100,$r->integer('size',10)));$page->getCollection()->transform(fn($question)=>['id'=>$question->id,'content'=>$question->content,'difficulty_id'=>$question->difficulty_id,'category'=>$question->category,'answers'=>$question->answers->map(fn($a)=>['id'=>$a->id,'answer_text'=>$a->answer_text])->values()]);return $page;}
 public function apiStart(Request $r){$s=$this->createSession($r->user());return response()->json(['data'=>$s,'question'=>$this->publicQuestion($s)],201);}
 public function apiCurrent(GameSession $session){$this->owned($session);if($this->expire($session))return response()->json(['data'=>$session,'question'=>null,'timeout'=>true],409);return response()->json(['data'=>$session,'question'=>$this->publicQuestion($session)]);}
 private function publicQuestion(GameSession $session){$q=$session->questions()->where('level',$session->current_level)->first();return $q?['level'=>$q->level,'content'=>$q->content_snapshot,'answers'=>collect($q->answers_snapshot)->map(fn($a)=>['id'=>$a['id'],'text'=>$a['text']])->values()]:null;}
 public function apiAnswer(Request $r,GameSession $session){$this->owned($session);if($this->expire($session))return response()->json(['message'=>'Đã hết thời gian trả lời.','data'=>$session],409);$v=$r->validate(['answer_id'=>'required|integer']);$sq=$session->questions()->where('level',$session->current_level)->firstOrFail();abort_unless(collect($sq->answers_snapshot)->contains(fn($answer)=>(int)$answer['id']===(int)$v['answer_id']),422,'Đáp án không thuộc câu hỏi này.');if(Schema::hasColumn('session_questions','selected_answer_id')){$sq->selected_answer_id=(int)$v['answer_id'];$sq->save();}$correct=(int)$v['answer_id']===(int)$sq->correct_answer_id;if($correct){$level=$session->current_level;$session->prize_amount=(int)(Prize::where('current_level',$level)->where('deleted',false)->value('money')??$level*100000);if(in_array($level,[5,10],true)&&Schema::hasColumn('game_sessions','safe_prize_amount'))$session->safe_prize_amount=$session->prize_amount;$session->current_level++;if($session->current_level>15){$session->status='WON';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='COMPLETED';}elseif(Schema::hasColumn('game_sessions','question_started_at')){$session->question_started_at=now();}}else{$session->status='LOST';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='WRONG_ANSWER';$session->prize_amount=$session->safe_prize_amount??0;}if($session->status!=='IN_PROGRESS')$session->finished_at=now();$session->save();return response()->json(['correct'=>$correct,'explanation'=>$sq->explanation_snapshot,'data'=>$session,'question'=>$session->status==='IN_PROGRESS'?$this->publicQuestion($session):null]);}
 public function apiStop(GameSession $session){$this->owned($session);if($this->expire($session))return response()->json(['message'=>'Đã hết thời gian trả lời.','data'=>$session],409);abort_unless($session->status==='IN_PROGRESS',409,'Phiên chơi đã kết thúc.');$session->status='STOPPED';if(Schema::hasColumn('game_sessions','end_reason'))$session->end_reason='PLAYER_STOP';$session->finished_at=now();$session->save();return response()->json(['data'=>$session]);}
 public function apiResult(GameSession $session){$this->owned($session);return response()->json(['data'=>$session,'questions'=>$session->questions()->orderBy('level')->get(['level','content_snapshot','answers_snapshot','explanation_snapshot'])]);}
}

