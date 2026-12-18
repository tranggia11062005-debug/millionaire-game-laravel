@if($paginator->hasPages())
<nav class="pagination" aria-label="Phân trang">
  @if($paginator->onFirstPage())<span class="btn outline small" aria-disabled="true">Trước</span>@else<a class="btn outline small" href="{{$paginator->previousPageUrl()}}">Trước</a>@endif
  <span>Trang {{$paginator->currentPage()}} / {{max(1,$paginator->lastPage())}}</span>
  @if($paginator->hasMorePages())<a class="btn outline small" href="{{$paginator->nextPageUrl()}}">Sau</a>@else<span class="btn outline small" aria-disabled="true">Sau</span>@endif
</nav>
@endif
