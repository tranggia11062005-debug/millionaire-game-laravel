@extends('layout')
@section('title','Đăng nhập')
@section('content')
<section class="auth-grid">
  <div class="auth-intro"><span class="eyebrow">AI LÀ TRIỆU PHÚ</span><h1>Kiến thức mở lối.<br>Bản lĩnh vươn xa.</h1><p>Mỗi câu hỏi là một cơ hội để bạn khám phá điều mới.</p><img class="hero-seal" src="/assets/logo-auth.png" alt="AI LÀ TRIỆU PHÚ" width="210" height="210"></div>
  <form class="panel auth-form" method="post" action="/login">@csrf
    <h2>Chào mừng trở lại</h2><p>Đăng nhập để bắt đầu hành trình triệu phú.</p>
    <label class="field">Tên đăng nhập hoặc email<input name="email" type="email" autocomplete="username" required autofocus></label>
    <label class="field">Mật khẩu<input name="password" type="password" maxlength="72" autocomplete="current-password" required></label>
    <div class="between"><label class="check"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label><a href="/forgot-password">Quên mật khẩu?</a></div>
    <button class="btn" type="submit">Đăng nhập</button><p class="text-center">Chưa có tài khoản? <a href="/register">Đăng ký ngay</a></p>
  </form>
</section>
@endsection
