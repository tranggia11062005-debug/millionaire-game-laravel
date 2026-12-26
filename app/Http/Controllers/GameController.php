<?php
namespace App\Http\Controllers;
use App\Models\{GameSession,Prize,Question,User};
use App\Models\GameSetting;
use App\Http\Controllers\Concerns\ManagesGameSessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password as PasswordRule;
class GameController extends Controller
{
 use ManagesGameSessions;
 public function home(){return view('home');}
 public function register(Request $r)
 {
  $r->merge(['email'=>strtolower(trim((string)$r->input('email')))]);
  $data=$r->validate([
   'name'=>'required|string|max:100',
   'username'=>'required|string|min:3|max:100|regex:/^[A-Za-z0-9_]+$/|unique:users,username',
   'email'=>['required','email','max:255','regex:/^[^@\s]+@gmail\.com$/','unique:users,email'],
   'password'=>['required','string',PasswordRule::min(8)->mixedCase(),'regex:/[^\p{L}\p{M}\p{N}\s]/u','confirmed'],
  ],[
   'email.required'=>'Vui lòng nhập email có đuôi @gmail.com.',
   'email.email'=>'Vui lòng nhập địa chỉ email hợp lệ có đuôi @gmail.com.',
   'email.regex'=>'Email phải sử dụng đuôi @gmail.com.',
   'password.min'=>'Mật khẩu phải có ít nhất 8 ký tự.',
   'password.mixed'=>'Mật khẩu phải có ít nhất một chữ hoa và một chữ thường.',
   'password.regex'=>'Mật khẩu phải có ít nhất một ký tự đặc biệt.',
   'password.confirmed'=>'Mật khẩu xác nhận chưa khớp.',
  ]);
  User::create(['name'=>$data['name'],'username'=>$data['username'],'email'=>$data['email'],'password'=>$data['password'],'role'=>'PLAYER','active'=>true]);
  return redirect('/login')->with('success','Đăng ký thành công. Vui lòng đăng nhập.');
 }
 public function login(Request $r){$data=$r->validate(['email'=>'required|string','password'=>'required']);$login=trim($data['email']);$user=User::where('email',strtolower($login))->orWhere('username',$login)->first();if($user&&$user->active&&\Illuminate\Support\Facades\Hash::check($data['password'],$user->password)){auth()->login($user,$r->boolean('remember'));$r->session()->regenerate();return redirect()->intended($user->role==='ADMIN'?'/admin':'/lobby');}return back()->withErrors(['email'=>'Thông tin đăng nhập không chính xác.']);}
 public function lobby()
 {
  $user=auth()->user();
  abort_unless($user->role==='PLAYER'&&$user->active,403);
  $activeSession=$user->sessions()->where('status','IN_PROGRESS')->latest('id')->first();
  if($activeSession&&$this->expire($activeSession))$activeSession=null;
  $sessions=$user->sessions();
  $completed=$user->sessions()->where('status','<>','IN_PROGRESS');
  $mostCorrect=0;
  if(Schema::hasColumn('session_questions','selected_answer_id')){
   $mostCorrect=(int)($user->sessions()->withCount(['questions as correct_count'=>fn($query)=>$query->whereNotNull('selected_answer_id')->whereColumn('selected_answer_id','correct_answer_id')])->get()->max('correct_count')??0);
  }else{$mostCorrect=max(0,(int)$user->sessions()->max('current_level')-1);}
  $stats=['sessions'=>$sessions->count(),'highestPrize'=>(int)$completed->max('prize_amount'),'mostCorrect'=>$mostCorrect];
  return view('lobby',compact('activeSession','stats'));
 }
 public function start()
 {
  return \Illuminate\Support\Facades\DB::transaction(function(){
   $user=User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
   $active=$user->sessions()->where('status','IN_PROGRESS')->latest('id')->lockForUpdate()->first();
   if($active&&!$this->expire($active))return redirect('/play/'.$active->id);
   return redirect('/play/'.$this->createSession($user)->id);
  });
 }
 public function play(GameSession $session)
 {
  $this->owned($session);
  if($this->expire($session))return redirect('/result/'.$session->id)->with('error','Hết thời gian trả lời.');
  if($session->status!=='IN_PROGRESS')return redirect('/result/'.$session->id);
  $sq=$session->questions()->where('level',$session->current_level)->first();
  $answered=$sq&&Schema::hasColumn('session_questions','selected_answer_id')&&$sq->selected_answer_id!==null;
  $timerStartedAt=$answered?now():$this->timerStart($session);
  if(!$answered&&Schema::hasColumn('game_sessions','question_started_at')&&!$session->question_started_at){$session->question_started_at=$timerStartedAt;$session->question_seconds=GameSetting::questionSeconds();$session->save();}
  $prizes=Prize::where('deleted',false)->orderBy('current_level')->get();
  return view('play',compact('session','sq','prizes','timerStartedAt','answered'));
 }
 public function answer(Request $request, GameSession $session)
 {
  $data=$request->validate(['question_id'=>'required|integer','answer_id'=>'required|integer']);
  $result=$this->submitAnswer($session,(int)$data['question_id'],(int)$data['answer_id']);
  $updated=$result['session'];
  if($result['expired'])return redirect('/result/'.$updated->id)->with('error','Hết thời gian trả lời.');
  $message=$result['correct']?'Chính xác!':'Chưa chính xác. '.$result['question']->explanation_snapshot;
  return redirect($updated->status==='IN_PROGRESS'?'/play/'.$updated->id:'/result/'.$updated->id)
   ->with($result['correct']?'success':'error',$message);
 }
 public function nextQuestion(GameSession $session)
 {
  $updated=$this->advanceQuestion($session);
  return redirect('/play/'.$updated->id);
 }
 public function stop(GameSession $session)
 {
  $result=$this->stopSession($session);
  if($result['expired'])return redirect('/result/'.$session->id)->with('error','Hết thời gian trả lời.');
  return redirect('/result/'.$session->id);
 }
 public function timeout(GameSession $session)
 {
  $this->owned($session);
  if($session->status!=='IN_PROGRESS')return response()->json(['expired'=>true,'redirect'=>url('/result/'.$session->id)]);
  if(!$this->expire($session))return response()->json(['expired'=>false],409);
  return response()->json(['expired'=>true,'redirect'=>url('/result/'.$session->id)]);
 }
 public function result(GameSession $session)
 {
  $this->owned($session);
  $timedOut=$session->end_reason==='TIMEOUT'||(request()->hasSession()&&request()->session()->get($this->timeoutKey($session),false));
  $correctCount=Schema::hasColumn('session_questions','selected_answer_id')
   ?$session->questions()->whereNotNull('selected_answer_id')->whereColumn('selected_answer_id','correct_answer_id')->count()
   :max(0,(int)$session->current_level-1);
  return view('result',compact('session','timedOut','correctCount'));
 }
 public function rankings(Request $request)
 {
  $period=$request->query('period','week');
  if(!in_array($period,['week','month','all'],true))$period='week';
  $since=match($period){'week'=>now()->subDays(7),'month'=>now()->subDays(30),default=>null};
  $sessions=GameSession::with('user')
   ->where('status','<>','IN_PROGRESS')
   ->whereHas('user',fn($query)=>$query->where('active',true))
   ->when($since,fn($query)=>$query->where('finished_at','>=',$since));
  $tracksAnswers=Schema::hasColumn('session_questions','selected_answer_id');
  if($tracksAnswers)$sessions->withCount(['questions as correct_count'=>fn($query)=>$query->whereColumn('selected_answer_id','correct_answer_id')]);
  $rows=$sessions->orderByDesc('prize_amount')->orderBy('finished_at')->orderBy('id')->get()
   ->unique('user_id')->take(100)->values()
   ->map(function($session,$index)use($tracksAnswers){
    $session->rank=$index+1;
    $session->ranking_level=$tracksAnswers?(int)$session->correct_count:max(0,(int)$session->current_level-1);
    return $session;
   });
  $currentUserId=auth()->id();
  return view('rankings',compact('rows','period','currentUserId'));
 }
}
