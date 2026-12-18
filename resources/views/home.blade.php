@extends('layout')
@section('title','Ai là triệu phú — Trang chủ')
@section('content')
<section class="hero">
  <div>
    <span class="eyebrow">SẴN SÀNG NGỒI VÀO GHẾ NÓNG?</span>
    <h1>15 câu hỏi.<br>Một giấc mơ triệu phú.</h1>
    <p>Thử thách kiến thức, chinh phục từng cột mốc<br>và tiến đến phần thưởng 250 triệu đồng.</p>
    <div class="actions">
      <a class="btn" href="{{auth()->check()?(auth()->user()->role==='ADMIN'?'/admin':'/lobby'):'/login'}}">{{auth()->check()&&auth()->user()->role==='ADMIN'?'VÀO QUẢN TRỊ':'CHƠI NGAY'}}</a>
      <a class="btn outline" href="/guide">Tìm hiểu luật chơi</a>
    </div>
    <small>15 câu hỏi • Mốc an toàn ở câu 5 và câu 10</small>
  </div>
  <div class="panel hero-award">
    <img class="hero-seal" src="/assets/logo-home.png" alt="AI LÀ TRIỆU PHÚ" width="280" height="280">
    <strong>250.000.000 đ</strong><small>PHẦN THƯỞNG CAO NHẤT</small>
  </div>
</section>
<section id="features" class="stats four" aria-label="Điểm nổi bật của trò chơi">
  <article class="panel stat"><span>Kho kiến thức</span><strong>Đa lĩnh vực</strong><small>Khoa học, lịch sử, văn hóa và hơn thế nữa</small></article>
  <article class="panel stat"><span>Trợ giúp</span><strong>4 cơ hội</strong><small>50:50, khán giả, người thân, chuyên gia</small></article>
  <article class="panel stat"><span>Chinh phục</span><strong>15 cấp độ</strong><small>Thử thách tăng dần qua từng câu hỏi</small></article>
  <article class="panel stat"><span>Cộng đồng</span><strong>Bảng xếp hạng</strong><small>So tài với người chơi trên toàn quốc</small></article>
</section>
@endsection
