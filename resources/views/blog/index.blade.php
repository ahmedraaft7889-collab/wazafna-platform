@extends('layouts.app', ['title' => $cat ? "مقالات {$cat->name}" : 'مقالات التوظيف والسيرة الذاتية', 'description' => 'نصايح السيرة الذاتية والمقابلات وقوانين العمل في السعودية والخليج ومصر.', 'canonical' => $cat ? route('blog.index', ['cat' => $cat->slug]) : route('blog.index'), 'noindex' => $posts->currentPage() > 1 || $q !== ''])

@section('content')
<section class="band-h">
  <div>
    <h1>{{ $q !== '' ? "نتائج البحث عن: {$q}" : ($cat ? "مقالات {$cat->name}" : 'نصايح للباحثين عن عمل') }}</h1>
    <p>{{ number_format($posts->total()) }} مقالة: إزاي تكتب CV يلفت النظر، تعدّي المقابلة، وتعرف حقوقك في الشغل.</p>
  </div>
  <form class="search" action="{{ route('blog.index') }}" method="get" role="search">
    <i class="ic i-search"></i>
    <label for="bq" class="sr">ابحث في المقالات</label>
    <input id="bq" name="q" type="search" value="{{ $q }}" placeholder="ابحث في المقالات، مثلًا: السيرة الذاتية" autocomplete="off" enterkeyhint="search">
    @if($cat)<input type="hidden" name="cat" value="{{ $cat->slug }}">@endif
    <button class="btn" type="submit">ابحث</button>
  </form>
</section>
<div style="height:16px"></div>
@if($cats->count() > 1)
  <nav class="chips" aria-label="أقسام المقالات">
    <a href="{{ route('blog.index') }}" @unless($cat) aria-current="page" @endunless>الكل</a>
    @foreach($cats as $c)<a href="{{ route('blog.index', ['cat' => $c->slug]) }}" @if($cat?->is($c)) aria-current="page" @endif>{{ $c->name }}</a>@endforeach
  </nav>
@endif

@if($posts->isEmpty())
  <div class="card empty"><i class="ic i-file"></i><h2 style="font-size:19px;margin:12px 0 4px">{{ $q !== '' ? 'مفيش مقالات بالكلمة دي' : 'مفيش مقالات هنا لسه' }}</h2><p class="muted" style="margin:0 0 16px">جرّب كلمة تانية أو شوف كل المقالات.</p><a class="btn" href="{{ route('blog.index') }}">اعرض كل المقالات</a></div>
@else
  @if($posts->onFirstPage() && $q === '')
    @include('partials.post-card', ['post' => $posts->first(), 'big' => true])
  @endif
  <div class="grid g3" style="margin-top:16px">
    @foreach($posts as $post)
      @continue($posts->onFirstPage() && $q === '' && $loop->first)
      @include('partials.post-card')
      @if($loop->iteration % 6 === 0 && ! $loop->last)<div class="g-full">@include('partials.ad', ['key' => 'blog_list'])</div>@endif
    @endforeach
  </div>
  @include('partials.ad', ['key' => 'blog_side'])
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
