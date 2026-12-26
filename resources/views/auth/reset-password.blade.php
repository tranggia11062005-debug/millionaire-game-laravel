@extends('layout')
@section('title','Đặt lại mật khẩu')
@section('content')
<section class="auth-grid">
  <div class="auth-intro"><span class="eyebrow">AI LÀ TRIỆU PHÚ</span><h1>Kiến thức mở lối.<br>Bản lĩnh vươn xa.</h1><p>Mỗi câu hỏi là một cơ hội để bạn khám phá điều mới.</p><img class="hero-seal" src="/assets/logo-auth.png" alt="AI LÀ TRIỆU PHÚ" width="210" height="210"></div>
  <form class="panel auth-form" method="post" action="/reset-password">@csrf
    <h2>Đặt lại mật khẩu</h2>
    <p>Tạo mật khẩu mới để bảo vệ tài khoản của bạn.</p>
    <input type="hidden" name="token" value="{{$token}}">
    <input type="hidden" name="email" value="{{old('email',$email)}}">
    <label class="field">Mật khẩu mới<input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Ít nhất 8 ký tự" required autofocus></label>
    <label class="field">Xác nhận mật khẩu mới<input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới" required></label>
    <button class="btn" type="submit">Lưu mật khẩu mới</button>
    <p>Liên kết khôi phục hợp lệ trong 15 phút.</p>
  </form>
</section>
@endsection
