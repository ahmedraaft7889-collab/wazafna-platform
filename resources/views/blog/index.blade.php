@extends('layouts.app', ['title' => $cat ? "مقالات {$cat->name}" : 'مقالات التوظيف والسيرة الذاتية', 'description' => 'نصايح السيرة الذاتية والمقابلات وقوانين العمل في السعودية والخليج ومصر.', 'canonical' => $cat ? route('blog.index', ['cat' => $cat->slug]) : route('blog.index'), 'noindex' => $posts->currentPage() > 1])

@section('content')
<div class="page-h">
  <h1>{{ $cat ? "مقالات {$cat->name}" : 'نصايح للباحثين عن عمل' }}</h1>
  <p>إزاي تكتب CV يلفت النظر، تعدّي المقابلة، وتعرف حقوقك في الشغل.</p>
</div>
@if($cats->count() > 1)
  <nav class="chips" aria-label="أقسام المقالات">
    <a href="{{ route('blog.index') }}" @unless($cat) aria-current="page" @endunless>الكل</a>
    @foreach($cats as $c)<a href="{{ route('blog.index', ['cat' => $c->slug]) }}" @if($cat?->is($c)) aria-current="page" @endif>{{ $c->name }}</a>@endforeach
  </nav>
@endif

@if($posts->isEmpty())
  <div class="card empty"><i class="ic i-file"></i><h2 style="font-size:19px;margin:12px 0 4px">مفيش مقالات هنا لسه</h2><a class="btn" href="{{ route('blog.index') }}">اعرض كل المقالات</a></div>
@else
  @if($posts->onFirstPage())
    @include('partials.post-card', ['post' => $posts->first(), 'big' => true])
  @endif
  <div class="grid g3" style="margin-top:16px">
    @foreach($posts as $post)
      @continue($posts->onFirstPage() && $loop->first)
      @include('partials.post-card')
    @endforeach
  </div>
  @if($posts->hasPages())
    <nav class="pager" aria-label="الصفحات">
      @if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}" rel="prev">الصفحة السابقة</a>@endif
      <span>صفحة {{ $posts->currentPage() }} من {{ $posts->lastPage() }}</span>
      @if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}" rel="next">الصفحة التالية</a>@endif
    </nav>
  @endif
@endif
<div class="sec">@include('partials.alert-box', ['alertFor' => ['label' => 'الوظايف الجديدة']])</div>
@endsection
