@extends('layout')
@section('title','Sảnh chơi')
@section('content')
<header class="public-heading"><span class="eyebrow">KHU VỰC NGƯỜI CHƠI</span><h1>Sảnh chơi</h1><p>Sẵn sàng bước vào ghế nóng và chinh phục 250 triệu đồng?</p></header>
<div class="lobby-grid">
  <section class="panel"><span class="eyebrow">{{$activeSession?'PHIÊN ĐANG DIỄN RA':'PHIÊN CHƠI MỚI'}}</span><h2>Chinh phục mốc<br>250 triệu đồng</h2><p>15 câu hỏi kiến thức tổng hợp • 4 quyền trợ giúp</p>@if($activeSession)<p>Bạn đang ở câu {{$activeSession->current_level}}.</p><a class="btn" href="/play/{{$activeSession->id}}">Tiếp tục ván</a>@else<form method="post" action="/game-sessions">@csrf<button class="btn" type="submit">VÀO GHẾ NÓNG</button></form>@endif</section>
  <aside class="panel"><div class="avatar">{{mb_substr(auth()->user()->name,0,1)}}</div><h2>{{auth()->user()->name}}</h2><p>{{auth()->user()->email}}</p><a class="btn outline" href="/profile">Xem hồ sơ</a></aside>
</div>
<section class="lobby-stats"><h2>Thành tích của bạn</h2><div class="stats">
 <article class="panel stat"><span>Số lượt chơi</span><strong>{{auth()->user()->sessions()->count()}}</strong></article>
 <article class="panel stat"><span>Kỷ lục tiền thưởng</span><strong>{{number_format((int)auth()->user()->sessions()->max('prize_amount'))}} đ</strong></article>
 <article class="panel stat"><span>Mốc cao nhất</span><strong>Câu {{(int)auth()->user()->sessions()->max('current_level')}}</strong></article>
</div></section>
@endsection
