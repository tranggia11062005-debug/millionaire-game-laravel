@extends('layout')
@section('title','Cài đặt trò chơi')
@section('content')
<div class="admin-layout">
  @include('admin.sidebar',['active'=>'settings'])
  <section class="admin-content">
    <header class="public-heading">
      <span class="eyebrow">QUẢN TRỊ HỆ THỐNG</span>
      <h1>Cài đặt trò chơi</h1>
      <p>Thiết lập thời gian và mốc tiền thưởng cho phiên chơi.</p>
    </header>

    <form class="panel game-settings-card" method="post" action="/admin/settings">
      @csrf
      <div class="settings-fields">
        <label class="field">
          <span>Số câu hỏi</span>
          <input type="text" value="15" readonly aria-describedby="fixed-game-rules">
        </label>
        <label class="field">
          <span>Thời gian mỗi câu (giây)</span>
          <input type="number" name="question_seconds" min="10" max="180" step="1" value="{{old('question_seconds',$questionSeconds)}}" required>
        </label>
        <label class="field">
          <span>Mốc an toàn thứ nhất</span>
          <input type="text" value="Câu 5 • {{number_format($prizes->get(5)?->money??0)}} đ" readonly aria-describedby="fixed-game-rules">
        </label>
        <label class="field">
          <span>Mốc an toàn thứ hai</span>
          <input type="text" value="Câu 10 • {{number_format($prizes->get(10)?->money??0)}} đ" readonly aria-describedby="fixed-game-rules">
        </label>
        <label class="field settings-wide">
          <span>Phần thưởng cao nhất</span>
          <input type="text" value="Câu 15 • {{number_format($prizes->get(15)?->money??0)}} đ" readonly aria-describedby="fixed-game-rules">
        </label>
      </div>

      <h2>Quyền trợ giúp</h2>
      <p class="settings-lifelines">50:50 <span>•</span> Hỏi ý kiến khán giả <span>•</span> Gọi người thân <span>•</span> Hỏi nhà thông thái</p>
      <p class="settings-help" id="fixed-game-rules">Số câu hỏi, mốc an toàn và quyền trợ giúp tuân theo luật chơi hiện tại. Mỗi quyền chỉ được sử dụng một lần trong một phiên chơi.</p>
      <div class="actions">
        <button class="btn" type="submit">Lưu cài đặt</button>
        <button class="btn outline" type="submit" formaction="/admin/settings/reset">Khôi phục mặc định</button>
      </div>
    </form>
  </section>
</div>
@endsection
