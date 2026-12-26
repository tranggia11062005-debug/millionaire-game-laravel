@extends('layout')
@section('title','Báo cáo và thống kê')
@section('content')
<div class="admin-layout">
  @include('admin.sidebar',['active'=>'reports'])
  <section class="admin-content admin-reports">
    <header class="public-heading report-heading">
      <div>
        <h1>Báo cáo và thống kê</h1>
        <p>Khoảng thời gian: {{\Carbon\Carbon::parse($from)->format('d/m/Y')}}–{{\Carbon\Carbon::parse($to)->format('d/m/Y')}}</p>
      </div>
      <a class="btn outline" href="/admin/reports/export?from={{$from}}&amp;to={{$to}}">Xuất báo cáo</a>
    </header>

    <form class="report-filters" method="get" action="/admin/reports">
      <label class="field"><span>Từ ngày</span><input type="date" name="from" value="{{$from}}" max="{{$to}}"></label>
      <label class="field"><span>Đến ngày</span><input type="date" name="to" value="{{$to}}" min="{{$from}}"></label>
      <button class="btn" type="submit">Lọc</button>
    </form>

    <div class="stats report-stats">
      <article class="panel stat"><span>Tổng người chơi</span><strong>{{number_format($stats['players'])}}</strong><small>Trong hệ thống</small></article>
      <article class="panel stat"><span>Tổng lượt chơi</span><strong>{{number_format($stats['sessions'])}}</strong><small>Trong khoảng thời gian</small></article>
      <article class="panel stat"><span>Tổng câu hỏi</span><strong>{{number_format($stats['questions'])}}</strong><small>Đang hoạt động</small></article>
      <article class="panel stat"><span>Cao nhất</span><strong>{{number_format($stats['highestPrize'])}} đ</strong><small>{{$stats['winner']?:'Chưa có người chơi'}}</small></article>
    </div>

    <div class="report-insights">
      <section class="panel report-answer-card">
        <h2>Tỷ lệ trả lời đúng / sai</h2>
        @if($tracksAnswers)
          <div class="report-answer-values">
            <strong class="report-correct-value">{{$stats['correctRate']}}%</strong><span>Đúng</span>
            <strong class="report-incorrect-value">{{$stats['incorrectRate']}}%</strong><span>Sai</span>
          </div>
          <div class="answer-rate-bar" role="img" aria-label="Đúng {{$stats['correctRate']}}%, sai {{$stats['incorrectRate']}}%">
            <span class="answer-rate-correct" style="width:{{$stats['correctRate']}}%"></span>
            <span class="answer-rate-incorrect" style="width:{{$stats['incorrectRate']}}%"></span>
          </div>
          <p>Dựa trên {{$stats['totalAnswers']}} câu trả lời đã ghi nhận.</p>
        @else
          <p>Cần chạy migration để bật thống kê câu trả lời.</p>
        @endif
      </section>

      <section class="panel report-outcomes">
        <h2>Kết quả phiên chơi</h2>
        @foreach($outcomeRates as $outcome)
          <div class="outcome-row"><span>{{$outcome['label']}}</span><strong>{{$outcome['rate']}}%</strong></div>
        @endforeach
        @if(!$stats['sessions'])<p>Chưa có phiên chơi trong khoảng thời gian này.</p>@endif
        <small>Tỷ lệ tính trên tổng lượt chơi trong khoảng thời gian.</small>
      </section>
    </div>

    <section class="panel report-category-table">
      <table aria-label="Thống kê theo danh mục">
        <thead><tr><th>Danh mục</th><th>Phạm vi câu hỏi</th><th>Số lượng</th><th>Tỷ lệ đúng</th><th>Đánh giá</th></tr></thead>
        <tbody>
          @forelse($categories as $category)
            <tr>
              <td>{{str_pad((string)($loop->iteration),2,'0',STR_PAD_LEFT)}}</td>
              <td>{{$category->category?:'Chưa phân loại'}}</td>
              <td>{{number_format($category->question_count)}}</td>
              <td><strong>{{$category->correct_rate}}%</strong></td>
              <td class="report-evaluation">{{$category->evaluation}}</td>
            </tr>
          @empty
            <tr><td colspan="5">Chưa có danh mục câu hỏi.</td></tr>
          @endforelse
        </tbody>
      </table>
    </section>
  </section>
</div>
@endsection
