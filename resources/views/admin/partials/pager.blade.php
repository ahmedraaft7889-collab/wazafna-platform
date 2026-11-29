@if($items->hasPages())
<nav class="pager" aria-label="الصفحات">
  @if(!$items->onFirstPage())<a href="{{ $items->previousPageUrl() }}">السابق</a>@endif
  <span>صفحة {{ $items->currentPage() }} من {{ $items->lastPage() }} · {{ number_format($items->total()) }}</span>
  @if($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}">التالي</a>@endif
</nav>
@endif
