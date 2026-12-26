@extends('layout')
@section('title','Đăng ký')
@section('content')
<section class="auth-grid">
  <div class="auth-intro"><span class="eyebrow">AI LÀ TRIỆU PHÚ</span><h1>Bắt đầu hành trình.<br>Chinh phục tri thức.</h1><p>Tạo tài khoản để lưu lại thành tích và so tài cùng cộng đồng.</p><img class="hero-seal" src="/assets/logo-auth.png" alt="AI LÀ TRIỆU PHÚ" width="210" height="210"></div>
  <form class="panel auth-form" method="post" action="/register">@csrf
    <h2>Tạo tài khoản</h2><p>Đăng ký để bắt đầu hành trình triệu phú.</p>
    <label class="field">Tên hiển thị<input name="name" maxlength="100" autocomplete="name" required value="{{old('name')}}"></label>
    <label class="field">Tên đăng nhập<input name="username" maxlength="100" minlength="3" pattern="[A-Za-z0-9_]+" autocomplete="username" required value="{{old('username')}}"></label>
    <label class="field">Email<input name="email" type="email" autocomplete="email" maxlength="255" pattern="[^@]+@[gG][mM][aA][iI][lL]\.[cC][oO][mM]" title="Vui lòng sử dụng email có đuôi @gmail.com." required value="{{old('email')}}"><small>Email bắt buộc phải có đuôi @gmail.com.</small>@foreach($errors->get('email') as $error)<small class="field-error" role="alert">{{$error}}</small>@endforeach</label>
    <label class="field">Mật khẩu<input name="password" type="password" minlength="8" pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[^A-Za-z0-9\s]).{8,}" title="Tối thiểu 8 ký tự, gồm chữ hoa, chữ thường và ký tự đặc biệt." autocomplete="new-password" required><small>Tối thiểu 8 ký tự, gồm ít nhất 1 chữ hoa, 1 chữ thường và 1 ký tự đặc biệt.</small>@foreach($errors->get('password') as $error)<small class="field-error" role="alert">{{$error}}</small>@endforeach</label>
    <label class="field">Xác nhận mật khẩu<input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>@foreach($errors->get('password_confirmation') as $error)<small class="field-error" role="alert">{{$error}}</small>@endforeach</label>
    <button class="btn" type="submit">Đăng ký</button><p class="text-center">Đã có tài khoản? <a href="/login">Đăng nhập</a></p>
  </form>
</section>
@endsection
