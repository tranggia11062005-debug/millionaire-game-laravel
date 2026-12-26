<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{csrf_token()}}">
  <title>Câu hỏi {{$session->current_level}} · Ai là triệu phú</title>
  <link rel="stylesheet" href="/assets/app.css?v=11">
</head>
<body>
@php($timerSeconds=(int)($session->question_seconds?:30))
@php($timerDeadline=$timerStartedAt->copy()->addSeconds($timerSeconds)->getTimestamp()*1000)
@php($serverNow=now()->getTimestamp()*1000)
@php($usedLifelines=$session->used_lifelines??[])
@php($definitions=['FIFTY_FIFTY'=>'50:50','AUDIENCE'=>'Khán giả','PHONE'=>'Gọi người thân','EXPERT'=>'Nhà thông thái'])
<div class="game-shell">
  <header class="game-header">
    <button class="btn outline" id="stop-button" type="button" onclick="document.getElementById('stop-game').showModal()">Dừng cuộc chơi</button>
    <a class="brand" href="/"><img class="seal" src="/assets/logo-header.png" width="58" height="58" alt=""><span>AI LÀ TRIỆU PHÚ</span></a>
    <span>Phiên #{{$session->id}}</span>
  </header>

  <main class="game-grid">
    <section class="question-area">
      <section class="play-lifelines" aria-label="Quyền trợ giúp">
        <div class="lifeline-actions">
          @foreach($definitions as $type=>$label)
            @php($entry=$usedLifelines[$type]??null)
            <button class="btn outline small lifeline-button" type="button" data-lifeline="{{$type}}" @disabled($answered||$entry||($type==='FIFTY_FIFTY'&&count($sq?->answers_snapshot??[])<=2))>
              <span class="lifeline-label">{{$label}}</span>
              @if($entry)<span class="lifeline-status">Đã dùng</span>@endif
            </button>
          @endforeach
        </div>
        <div id="lifeline-message" aria-live="polite"></div>
        @foreach($definitions as $type=>$label)
          @php($entry=$usedLifelines[$type]??null)
          @if($entry&&$entry['level']===$session->current_level&&$type!=='FIFTY_FIFTY')
            <div class="lifeline-result">
              <h4>{{$label}}</h4>
              @if(isset($entry['result']['votes']))
                <ul class="lifeline-votes">
                  @foreach($sq?->answers_snapshot??[] as $answer)
                    @php($percent=$entry['result']['votes'][(string)$answer['id']]??0)
                    <li><span>{{$answer['text']}}</span><progress aria-label="{{$answer['text']}}" value="{{$percent}}" max="100"></progress><span>{{$percent}}%</span></li>
                  @endforeach
                </ul>
              @else
                @php($suggested=$entry['result']['suggestedAnswerId']??null)
                <p>Gợi ý chọn {{collect($sq?->answers_snapshot??[])->firstWhere('id',$suggested)['text']??'đáp án được đề xuất'}}.</p>
                @if(!empty($entry['result']['hint']))<p>{{$entry['result']['hint']}}</p>@endif
              @endif
            </div>
          @endif
        @endforeach
      </section>

      <div class="between">
        <span class="eyebrow">CÂU HỎI {{$session->current_level}} / 15</span>
        @unless($answered)<div class="timer" id="game-timer" role="timer" aria-label="Còn {{$timerSeconds}} giây">{{$timerSeconds}} GIÂY</div>@endunless
      </div>

      @if($sq)
        @php($fifty=$usedLifelines['FIFTY_FIFTY']??null)
        @php($eliminated=$fifty&&$fifty['level']===$session->current_level?($fifty['result']['eliminatedAnswerIds']??[]):[])
        <div class="question-box"><h1>{{$sq->content_snapshot}}</h1></div>
        @if($answered)
          @php($isCorrect=(int)$sq->selected_answer_id==(int)$sq->correct_answer_id)
          @php($correctAnswer=collect($sq->answers_snapshot)->firstWhere('id',$sq->correct_answer_id))
          <div class="answers-grid answered" role="group" aria-label="Các đáp án">
            @foreach($sq->answers_snapshot as $i=>$answer)
              <label @class(['answer','selected'=>(int)$sq->selected_answer_id===(int)$answer['id'],'correct'=>(int)$sq->correct_answer_id===(int)$answer['id']])>
                <input type="radio" @checked((int)$sq->selected_answer_id==(int)$answer['id']) @disabled(true)><b>{{chr(65+$i)}}.</b>{{$answer['text']}}
              </label>
            @endforeach
          </div>
          @if($isCorrect)
            <div class="answer-result correct-result" role="status">
              <strong>Chúc mừng bạn đã trả lời đúng</strong>
              @if($sq->explanation_snapshot)<p>{{$sq->explanation_snapshot}}</p>@endif
            </div>
          @else
            <div class="answer-result wrong-result" role="status">Đáp án chính xác: {{$correctAnswer['text']??''}}</div>
          @endif
          <form method="post" action="/play/{{$session->id}}/next" class="actions">@csrf<button class="btn" type="submit">Câu tiếp theo</button></form>
        @else
          <form method="post" action="/play/{{$session->id}}" id="answer-form">
            @csrf
            <input type="hidden" name="question_id" value="{{$sq->id}}">
            <div class="answers-grid" role="group" aria-label="Các đáp án">
              @foreach($sq->answers_snapshot as $i=>$answer)
                <label class="answer" @if(in_array($answer['id'],$eliminated)) hidden @endif>
                  <input type="radio" name="answer_id" value="{{$answer['id']}}" required><b>{{chr(65+$i)}}.</b>{{$answer['text']}}
                </label>
              @endforeach
            </div>
            <div class="actions"><button class="btn" type="submit">Xác nhận đáp án</button></div>
          </form>
        @endif
      @else
        <div class="panel question-box"><h1>Không còn câu hỏi trong phiên chơi.</h1></div>
      @endif
      <p class="caption">Mức bảo toàn: {{number_format($session->safe_prize_amount??0)}} đ • Tiền thưởng trong trò chơi mang tính mô phỏng.</p>
    </section>

    <aside class="panel game-prize-ladder">
      <h2>MỨC TIỀN THƯỞNG</h2>
      @foreach($prizes as $prize)
        <div class="prize-row {{$prize->current_level===$session->current_level?'active':''}} {{in_array($prize->current_level,[5,10,15])?'milestone':''}}"><span>{{$prize->current_level}}</span><b>{{number_format($prize->money)}} đ</b></div>
      @endforeach
      <small>Tiền thưởng hiện tại: {{number_format($session->prize_amount)}} đ</small>
      <small>Mức thưởng của ván được chốt khi bắt đầu.</small>
    </aside>
  </main>
</div>

<dialog id="stop-game" class="admin-dialog">
  <div class="admin-dialog-heading"><h2>Dừng ván chơi?</h2><button class="btn outline small" type="button" onclick="document.getElementById('stop-game').close()">Đóng</button></div>
  <p>Máy chủ sẽ chốt kết quả của ván này.</p>
  <form method="post" action="/play/{{$session->id}}/stop">@csrf<button class="btn" type="submit">Xác nhận dừng</button></form>
</dialog>
@if(!$answered)
  <form id="timeout-form" method="post" action="/play/{{$session->id}}/timeout" hidden>@csrf</form>
  <script>
    (()=>{
      const timer=document.getElementById('game-timer');
      const deadline=@json($timerDeadline);
      const serverNow=@json($serverNow);
      const deadlineClock=performance.now()+(deadline-serverNow);
      const answerForm=document.getElementById('answer-form');
      const timeoutForm=document.getElementById('timeout-form');
      const stopButton=document.getElementById('stop-button');
      let verifying=false,interval=null;
      async function verifyTimeout(){
        if(verifying)return;
        verifying=true;
        answerForm?.querySelectorAll('input,button').forEach(control=>control.disabled=true);
        document.querySelectorAll('[data-lifeline]').forEach(button=>button.disabled=true);
        if(stopButton)stopButton.disabled=true;
        try{
          const response=await fetch(timeoutForm.action,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:new URLSearchParams(new FormData(timeoutForm))});
          const result=await response.json();
          if(result.expired&&result.redirect){window.location.assign(result.redirect);return;}
        }catch(error){}
        finally{verifying=false;}
        setTimeout(tick,1000);
      }
      function tick(){
        const remaining=Math.max(0,Math.ceil((deadlineClock-performance.now())/1000));
        timer.textContent=remaining+' GIÂY';
        timer.setAttribute('aria-label','Còn '+remaining+' giây');
        timer.classList.toggle('urgent',remaining<=5);
        if(remaining===0){if(interval)clearInterval(interval);verifyTimeout();}
      }
      tick();
      interval=setInterval(tick,250);
      answerForm?.addEventListener('submit',event=>{if(performance.now()>=deadlineClock){event.preventDefault();tick();}});
    })();

    document.querySelectorAll('[data-lifeline]').forEach(button=>button.addEventListener('click',async()=>{
      if(button.disabled)return;
      button.disabled=true;
      const box=document.getElementById('lifeline-message');
      box.className='';box.textContent='Đang sử dụng quyền trợ giúp…';
      try{
        const response=await fetch('/game-sessions/{{$session->id}}/lifelines',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({type:button.dataset.lifeline})});
        const data=await response.json();
        if(!response.ok)throw new Error(data.message||'Không thể sử dụng quyền trợ giúp.');
        window.location.reload();
      }catch(error){button.disabled=false;box.className='notice';box.textContent=error.message;}
    }));
  </script>
@endif
</body>
</html>
