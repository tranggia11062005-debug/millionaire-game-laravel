@extends('layout')
@section('title','Lịch sử chơi')
@section('content')
<div class="public-page"><header class="public-heading"><span class="eyebrow">HÀNH TRÌNH CỦA BẠN</span><h1>Lịch sử chơi</h1><p>Xem lại những lần bạn đã bước vào ghế nóng.</p></header><section class="panel public-card history-table"><table><thead><tr><th>Phiên</th><th>Ngày chơi</th><th>Trạng thái</th><th>Tiền thưởng</th><th></th></tr></thead><tbody>@forelse($sessions as $session)<tr><td>#{{$session->id}}</td><td>{{$session->started_at?->format('d/m/Y H:i')}}</td><td>{{$session->status}}</td><td class="history-money">{{number_format($session->prize_amount)}} đ</td><td><a href="/history/{{$session->id}}">Xem chi tiết</a></td></tr>@empty<tr><td colspan="5">Bạn chưa có phiên chơi nào.</td></tr>@endforelse</tbody></table></section><div class="history-pagination">@include('components.admin-pagination',['paginator'=>$sessions])</div></div>
@endsection
