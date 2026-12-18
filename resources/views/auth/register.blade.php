@extends('layout')
@section('title','Đăng ký')
@section('content')
<section class="auth-grid">
  <div class="auth-intro"><span class="eyebrow">AI LÀ TRIỆU PHÚ</span><h1>Bắt đầu hành trình.<br>Chinh phục tri thức.</h1><p>Tạo tài khoản để lưu lại thành tích và so tài cùng cộng đồng.</p><img class="hero-seal" src="/assets/logo-auth.png" alt="AI LÀ TRIỆU PHÚ" width="210" height="210"></div>
  <form class="panel auth-form" method="post" action="/register">@csrf
    <h2>Tạo tài khoản</h2><p>Đăng ký để bắt đầu hành trình triệu phú.</p>
    <label class="field">Tên hiển thị<input name="name" maxlength="100" autocomplete="name" required value="{{old('name')}}"></label>
    <label class="field">Email<input name="email" type="email" autocomplete="email" required value="{{old('email')}}"></label>
    <label class="field">Mật khẩu<input name="password" type="password" minlength="8" autocomplete="new-password" required></label>
    <label class="field">Xác nhận mật khẩu<input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></label>
    <button class="btn" type="submit">Đăng ký</button><p class="text-center">Đã có tài khoản? <a href="/login">Đăng nhập</a></p>
  </form>
</section>
@endsection
