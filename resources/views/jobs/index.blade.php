@extends('layouts.app', [
  'title' => $seoTitle, 'description' => $seoDescription, 'canonical' => $canonical, 'noindex' => $noindex,
  'schema' => \App\Support\Seo::graph(\App\Support\Seo::organization(), \App\Support\Seo::breadcrumbs($crumbs)),
])

@section('content')
<div class="page-h">
  <h1>{{ $heading }}</h1>
  <p>{{ number_format($jobs->total()) }} وظيفة متاحة</p>
</div>
<form class="search" action="{{ route('jobs.index') }}" method="get" role="search" style="margin-bottom:20px">
  <i class="ic i-search"></i>
  <label for="q" class="sr">ابحث عن وظيفة</label>
  <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="المسمى الوظيفي أو اسم الشركة" autocomplete="off" enterkeyhint="search">
  <button class="btn" type="submit">ابحث</button>
</form>
@if($intro)<div class="prose" style="margin-bottom:20px">{!! $intro !!}</div>@endif

@if(!empty($fields) && isset($place))
  <nav class="chips" aria-label="التخصصات">
    @foreach($fields as $f)<a href="{{ route('jobs.place.field', [$place, $f->slug]) }}">{{ $f->name }}</a>@endforeach
  </nav>
@endif

@if($jobs->isEmpty())
  <div class="card empty">
    <i class="ic i-search"></i>
    <h2 style="font-size:19px;margin:12px 0 4px">مفيش وظائف متاحة هنا دلوقتي</h2>
    <p class="muted" style="margin:0 0 16px">جرّب كلمة تانية، أو شوف كل الوظائف المتاحة.</p>
    <a class="btn" href="{{ route('jobs.index') }}">اعرض أحدث الوظائف</a>
  </div>
  <div class="sec">@include('partials.alert-box', ['alertFor' => $alertFor ?? []])</div>
@else
  <div class="grid g2">
    @foreach($jobs as $i => $job)
      @include('partials.job-card')
      @if($i === 5) <div style="grid-column:1/-1">@include('partials.ad', ['key' => 'list_inline'])</div> @endif
    @endforeach
  </div>
  @if($jobs->hasPages())
    <nav class="pager" aria-label="الصفحات">
      @if($jobs->previousPageUrl())<a href="{{ $jobs->previousPageUrl() }}" rel="prev">الصفحة السابقة</a>@endif
      <span>صفحة {{ $jobs->currentPage() }} من {{ $jobs->lastPage() }}</span>
      @if($jobs->nextPageUrl())<a href="{{ $jobs->nextPageUrl() }}" rel="next">الصفحة التالية</a>@endif
    </nav>
  @endif
  <div class="sec">@include('partials.alert-box', ['alertFor' => $alertFor ?? []])</div>
@endif
@endsection
