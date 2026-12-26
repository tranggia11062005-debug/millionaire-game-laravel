@extends('layout')
@section('title','Hồ sơ')
@section('content')
@php
  $user=auth()->user();
  $playCount=$user->sessions()->count();
  $bestPrize=(int)$user->sessions()->max('prize_amount');
  $rank=(int)\App\Models\User::query()
    ->where('active',true)
    ->withMax('sessions','prize_amount')
    ->get()
    ->sortByDesc('sessions_max_prize_amount')
    ->pluck('id')
    ->search($user->id);
  $rank=$rank===false?null:$rank+1;
@endphp
<div class="public-page profile-page">
  <header class="public-heading">
    <h1>Hồ sơ của tôi</h1>
    <p>Quản lý thông tin cá nhân và bảo mật tài khoản.</p>
  </header>

  <div class="profile-layout">
    <aside class="panel profile-summary">
      <div class="profile-avatar-wrap">
        @if($user->avatar)
          <img id="profile-avatar-preview" class="profile-avatar" src="{{asset('storage/'.$user->avatar)}}" alt="Ảnh đại diện">
        @else
          <div id="profile-avatar-preview" class="profile-avatar profile-avatar-initial">{{mb_substr($user->name,0,1)}}</div>
        @endif
      </div>
      <h2>{{$user->name}}</h2>
      <form method="post" action="/profile/avatar" enctype="multipart/form-data" id="avatar-form">
        @csrf
        <label class="btn outline profile-avatar-button" for="avatar">Thay ảnh đại diện</label>
        <input id="avatar" name="avatar" type="file" accept="image/*" hidden>
      </form>
      <p class="profile-stat-line">{{$playCount}} lượt chơi <span>•</span> Thứ hạng #{{$rank??'—'}}</p>
      <p class="profile-best-prize">Kỷ lục: {{number_format($bestPrize)}} đ</p>
    </aside>

    <div class="profile-details">
      <form class="panel profile-card" method="post" action="/profile">
        @csrf
        <h2>Thông tin cá nhân</h2>
        <div class="profile-fields">
          <label class="field"><span>Họ và tên</span><input name="name" value="{{old('name',$user->name)}}" required maxlength="100"></label>
          <label class="field"><span>Tên đăng nhập</span><input name="username" value="{{old('username',$user->username)}}" required maxlength="100"></label>
          <label class="field"><span>Email</span><input name="email" type="email" value="{{old('email',$user->email)}}" required></label>
          <label class="field"><span>Số điện thoại</span><input name="phone" type="tel" value="{{old('phone',$user->phone)}}" maxlength="30" placeholder="090 123 4567"></label>
        </div>
        <div class="profile-actions">
          <button class="btn profile-save" type="submit">Lưu thay đổi</button>
          <a class="btn outline" href="/profile">Hủy</a>
        </div>
      </form>

      <form class="panel profile-card password-card" method="post" action="/profile/password">
        @csrf
        <h2>Bảo mật tài khoản</h2>
        <label class="field"><span>Mật khẩu hiện tại</span><input name="current_password" type="password" autocomplete="current-password"></label>
        <div class="profile-fields">
          <label class="field"><span>Mật khẩu mới</span><input name="password" type="password" autocomplete="new-password"></label>
          <label class="field"><span>Xác nhận mật khẩu</span><input name="password_confirmation" type="password" autocomplete="new-password"></label>
        </div>
        <div class="profile-actions">
          <button class="btn profile-save" type="submit">Đổi mật khẩu</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  document.getElementById('avatar')?.addEventListener('change', function () {
    if (!this.files[0]) return;
    const preview=document.getElementById('profile-avatar-preview');
    preview.outerHTML='<img id="profile-avatar-preview" class="profile-avatar" alt="Ảnh đại diện">';
    document.getElementById('profile-avatar-preview').src=URL.createObjectURL(this.files[0]);
    document.getElementById('avatar-form').submit();
  });
</script>
@endsection
