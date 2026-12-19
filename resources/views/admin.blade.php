@extends('layout')
@section('title','Tổng quan hệ thống')
@section('content')
<div class="admin-layout">@include('admin.sidebar',['active'=>'dashboard'])<section class="admin-content">
<header class="public-heading"><span class="eyebrow">AI LÀ TRIỆU PHÚ</span><h1>Tổng quan hệ thống</h1><p>Theo dõi người chơi, nội dung và kết quả phiên chơi.</p></header>
<form class="report-filters" method="get" data-live-filter data-results="#dashboard-results"><label class="field"><span>Từ ngày</span><input type="date" name="from" value="{{$from}}" max="{{$to?:'9999-12-31'}}"></label><label class="field"><span>Đến ngày</span><input type="date" name="to" value="{{$to}}" min="{{$from?:'0001-01-01'}}"></label><a class="btn outline" href="/admin" data-reset-filters data-results="#dashboard-results">Tất cả thời gian</a></form>
<div id="dashboard-results">
<div class="stats report-stats"><article class="panel stat"><span>Người dùng</span><strong>{{$stats['users']}}</strong></article><article class="panel stat"><span>Câu hỏi đang bật</span><strong>{{$stats['questions']}}</strong></article><article class="panel stat"><span>Phiên chơi</span><strong>{{$stats['sessions']}}</strong></article><article class="panel stat"><span>Tỉ lệ trả lời đúng</span><strong>{{$tracksAnswers?$stats['correctRate'].'%':'—'}}</strong><small>{{$tracksAnswers?$stats['correctAnswers'].' / '.$stats['totalAnswers'].' câu':'Cần chạy php artisan migrate để bật thống kê'}}</small></article></div>
<section class="panel report-breakdown"><h2>Trạng thái phiên chơi</h2>@foreach(['IN_PROGRESS'=>'Đang chơi','WON'=>'Chiến thắng','LOST'=>'Thua','STOPPED'=>'Đã dừng'] as $status=>$label)<div class="report-metric"><span>{{$label}}</span><progress aria-label="{{$label}}" value="{{$stats['statuses'][$status]??0}}" max="{{$stats['sessions']?:1}}"></progress><strong>{{$stats['statuses'][$status]??0}}</strong></div>@endforeach<p>Tiền thưởng cao nhất: <strong>{{number_format($stats['highestPrize'])}} đ</strong></p></section>
<section class="panel public-card"><h2>Quản lý hệ thống</h2><div class="actions"><a class="btn" href="/admin/users">Xem người dùng</a><a class="btn outline" href="/admin/questions">Quản lý câu hỏi</a><a class="btn outline" href="/admin/history">Lịch sử phiên chơi</a></div></section>
</div>
</section></div>
@endsection
