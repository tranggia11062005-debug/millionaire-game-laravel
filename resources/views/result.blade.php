@extends('layout')
@section('title','Kết quả ván chơi')
@section('content')
<header class="public-heading"><h1>Kết quả ván chơi</h1></header>
<section class="panel result"><span class="eyebrow">{{$session->status==='WON'?'CHINH PHỤC THÀNH CÔNG':'PHIÊN CHƠI ĐÃ KẾT THÚC'}}</span><h2>{{$session->status==='WON'?'Bạn là triệu phú!':'Cảm ơn bạn đã thử sức!'}}</h2><strong class="big-money">{{number_format($session->prize_amount)}} đ</strong><p>Tiến trình: {{$session->status==='WON'?15:max(0,$session->current_level-1)}} / 15 câu · {{$session->status==='LOST'?($session->end_reason==='TIMEOUT'?'Hết thời gian trả lời':'Trả lời sai'):($session->status==='STOPPED'?'Dừng chơi':'Hoàn thành')}}</p><div class="actions"><a class="btn" href="/lobby">Về sảnh</a><a class="btn outline" href="/history/{{$session->id}}">Xem lại câu trả lời</a></div></section>
@endsection
