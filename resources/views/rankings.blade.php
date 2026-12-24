@extends('layout')

@section('title', 'Bảng xếp hạng')

@section('content')
<div class="ranking-page">
  <header class="public-heading">
    <h1>Bảng xếp hạng</h1>
    <p>Vinh danh những người chơi có thành tích xuất sắc.</p>
  </header>

  <form class="actions ranking-periods" method="get" action="/rankings" role="group" aria-label="Khoảng thời gian xếp hạng">
    @foreach(['week' => 'Tuần', 'month' => 'Tháng', 'all' => 'Tất cả'] as $value => $label)
      <button class="btn {{$period === $value ? '' : 'outline'}}" type="submit" name="period" value="{{$value}}" aria-pressed="{{$period === $value ? 'true' : 'false'}}">{{$label}}</button>
    @endforeach
  </form>

  @if($rows->isEmpty())
    <section class="panel empty-state" role="status"><h2>Chưa có lượt chơi hoàn thành trong khoảng thời gian này.</h2></section>
  @else
    <div class="stats history-stats">
      @foreach($rows->take(3) as $row)
        <article class="stat panel">
          <span>HẠNG {{$row->rank}}</span>
          <strong>{{$row->user?->name}}</strong>
          <small>{{number_format($row->prize_amount)}} đ</small>
        </article>
      @endforeach
    </div>

    <section class="panel history-table">
      <table aria-label="Bảng xếp hạng người chơi">
        <thead>
          <tr>
            <th scope="col">Hạng</th>
            <th scope="col">Người chơi</th>
            <th scope="col">Mức cao nhất</th>
            <th scope="col">Tiền thưởng</th>
          </tr>
        </thead>
        <tbody>
          @foreach($rows as $row)
            <tr @class(['my-rank' => (int) $row->user_id === (int) $currentUserId])>
              <th scope="row">{{$row->rank}}</th>
              <td>{{$row->user?->name}}{{(int) $row->user_id === (int) $currentUserId ? ' (Bạn)' : ''}}</td>
              <td>Câu {{$row->ranking_level}}</td>
              <td class="history-money">{{number_format($row->prize_amount)}} đ</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </section>
  @endif
</div>
@endsection
