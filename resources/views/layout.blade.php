<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#020d20"><title>@yield('title', 'Ai là triệu phú')</title>
  <link rel="icon" href="/assets/favicon.png"><link rel="stylesheet" href="/assets/app.css?v=13">
</head>
<body>
<div class="site">
<header class="header">
  <a class="brand" href="/"><img class="seal" src="/assets/logo-header.png" alt="" width="58" height="58"><span>AI LÀ TRIỆU PHÚ</span></a>
  <nav aria-label="Điều hướng chính">
    <a class="{{request()->routeIs('home')?'active':''}}" href="/">Trang chủ</a>
    <a class="{{request()->is('guide')?'active':''}}" href="/guide">Hướng dẫn</a>
    <a class="{{request()->is('rankings')?'active':''}}" href="/rankings">Bảng xếp hạng</a>
    @auth
      @if(auth()->user()->role==='PLAYER')<a href="/history">Lịch sử</a>@endif
      <a href="/profile">{{auth()->user()->name}}</a>
      @if(auth()->user()->role==='ADMIN')<a href="/admin">Quản trị</a>@endif
      <form method="post" action="/logout" style="display:inline">@csrf<button type="submit" class="btn outline small">Đăng xuất</button></form>
    @else
      <a class="btn outline small" href="/login">Đăng nhập</a><a class="btn small" href="/register">Đăng ký</a>
    @endauth
  </nav>
</header>
<main id="main-content" class="container" tabindex="-1">
  @if(session('success'))<div class="notice success" role="status">{{session('success')}}</div>@endif
  @if(session('error'))<div class="notice" role="alert">{{session('error')}}</div>@endif
  @if($errors->any())<div class="notice" role="alert">{{$errors->first()}}</div>@endif
  @yield('content')
</main>
<footer class="footer"><b>AI LÀ TRIỆU PHÚ</b><span>Trải nghiệm kiến thức mỗi ngày</span><nav aria-label="Liên kết cuối trang"><a href="/guide">Luật chơi và trợ giúp</a><a href="/guide#knowledge">Góc kiến thức</a></nav></footer>
</div>
<script src="/assets/admin-filters.js?v=2" defer></script>
</body>
</html>
