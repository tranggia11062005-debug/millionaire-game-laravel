@extends('layout')
@section('title', 'Chi tiết phiên chơi')
@section('content')
<div class="public-page">
  <header class="public-heading">
    <span class="eyebrow">LỊCH SỬ CHƠI</span>
    <h1>Chi tiết phiên #{{$session->id}}</h1>
    <p>{{$session->status}} · Tiền thưởng {{number_format($session->prize_amount)}} đ</p>
  </header>

  <section class="panel public-card">
    <h2>Quyền trợ giúp đã dùng</h2>
    @php($lifelines=$session->used_lifelines??[])
    @if(empty($lifelines))
      <p>Ván này chưa dùng quyền trợ giúp.</p>
    @else
      <ul>
        @foreach($lifelines as $type=>$entry)
          <li>{{['FIFTY_FIFTY'=>'50:50','AUDIENCE'=>'Khán giả','PHONE'=>'Gọi người thân','EXPERT'=>'Nhà thông thái'][$type]??$type}} · Câu {{$entry['level']??'—'}}</li>
        @endforeach
      </ul>
    @endif
  </section>

  @php($answers=$session->questions()->whereNotNull('selected_answer_id')->orderBy('level')->get())
  @if($answers->isEmpty())
    <section class="panel empty-state"><h2>Ván này chưa có đáp án đã chốt</h2></section>
  @else
    <section class="panel history-table">
      <table aria-label="Câu trả lời đã chốt">
        <thead><tr><th scope="col">Kết quả</th><th scope="col">Nội dung</th><th scope="col">Đã chọn</th><th scope="col">Đáp án đúng</th></tr></thead>
        <tbody>
          @foreach($answers as $answer)
            @php($choices=collect($answer->answers_snapshot))
            @php($chosen=$choices->first(fn($item)=>(int)$item['id']===(int)$answer->selected_answer_id))
            @php($correct=$choices->first(fn($item)=>(int)$item['id']===(int)$answer->correct_answer_id))
            @php($isCorrect=(int)$answer->selected_answer_id===(int)$answer->correct_answer_id)
            <tr>
              <th scope="row" class="{{$isCorrect?'history-correct':'history-wrong'}}">Câu {{$answer->level}} · {{$isCorrect?'Đúng':'Sai'}}</th>
              <td>{{$answer->content_snapshot}}</td>
              <td>{{$chosen['text']??'—'}}</td>
              <td>{{$correct['text']??'—'}}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </section>
  @endif
  <a class="btn outline" href="/history">Quay lại lịch sử</a>
</div>
@endsection
