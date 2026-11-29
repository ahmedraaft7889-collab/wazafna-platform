@extends('layouts.app', [
  'title' => $seoTitle, 'description' => $seoDescription, 'canonical' => $canonical, 'noindex' => $noindex,
  'schema' => \App\Support\Seo::graph(\App\Support\Seo::organization(), \App\Support\Seo::breadcrumbs($crumbs)),
])

@section('content')
<h1>{{ $heading }}</h1>
<p class="muted">{{ number_format($jobs->total()) }} وظيفة متاحة</p>
@if($intro)<div class="prose">{!! $intro !!}</div>@endif

@if(!empty($fields) && isset($place))
  <div style="display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 18px">
    @foreach($fields as $f)<a class="tag" href="{{ route('jobs.place.field', [$place, $f->slug]) }}">{{ $f->name }}</a>@endforeach
  </div>
@endif

@if($jobs->isEmpty())
  <div class="card"><p>مفيش وظائف متاحة هنا دلوقتي. شوف <a href="{{ route('jobs.index') }}">أحدث الوظائف</a>، أو اشترك وهنبعتلك أول ما تنزل وظيفة.</p></div>
  @include('partials.alert-box', ['alertFor' => $alertFor ?? []])
@else
  <div class="grid g2">
    @foreach($jobs as $i => $job)
      @include('partials.job-card')
      @if($i === 5) <div style="grid-column:1/-1">@include('partials.ad', ['key' => 'list_inline'])</div> @endif
    @endforeach
  </div>
  @include('partials.alert-box', ['alertFor' => $alertFor ?? []])
  @if($jobs->hasPages())
    <nav class="pager" aria-label="الصفحات">
      @if($jobs->previousPageUrl())<a href="{{ $jobs->previousPageUrl() }}" rel="prev">السابق</a>@endif
      <span>صفحة {{ $jobs->currentPage() }} من {{ $jobs->lastPage() }}</span>
      @if($jobs->nextPageUrl())<a href="{{ $jobs->nextPageUrl() }}" rel="next">التالي</a>@endif
    </nav>
  @endif
@endif
@endsection
