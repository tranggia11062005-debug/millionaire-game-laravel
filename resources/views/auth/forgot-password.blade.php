@extends('layout')
@section('title','Quên mật khẩu')
@section('content')
<section class="auth-grid">
  <div class="auth-intro"><span class="eyebrow">AI LÀ TRIỆU PHÚ</span><h1>Kiến thức mở lối.<br>Bản lĩnh vươn xa.</h1><p>Mỗi câu hỏi là một cơ hội để bạn khám phá điều mới.</p><img class="hero-seal" src="/assets/logo-auth.png" alt="AI LÀ TRIỆU PHÚ" width="210" height="210"></div>
  <form class="panel auth-form" method="post" action="/forgot-password">@csrf
    <h2>Quên mật khẩu?</h2>
    <p>Nhập email đã đăng ký để nhận liên kết khôi phục.</p>
    <label class="field">Email<input name="email" type="email" autocomplete="email" placeholder="an@example.com" value="{{old('email')}}" required autofocus></label>
    <button class="btn" type="submit">Gửi liên kết khôi phục</button>
    <a href="/login">Quay lại đăng nhập</a>
    <p>Nếu email tồn tại trong hệ thống, bạn sẽ nhận được hướng dẫn.</p>
  </form>
</section>
@endsection
