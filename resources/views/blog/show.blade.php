@extends('layouts.app', [
  'title' => $post->seo_title ?: \App\Support\Seo::shortTitle($post->title, 60),
  'description' => $post->seo_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($post->excerpt ?: $post->body)), 160),
  'canonical' => $post->url(),
  'ogType' => 'article',
  'ogImage' => $post->cover,
  'schema' => $schema,
  'markdown' => route('blog.md', $post->slug),
])

@php($updated = $post->updated_at && $post->published_at && $post->updated_at->gt($post->published_at->copy()->addDay()) && $post->updated_at->gt($post->created_at->copy()->addDay()) ? $post->updated_at : null)
@php($mins = max(1, (int) ceil(count(preg_split('/\s+/u', trim(strip_tags((string) $post->body)))) / 200)))
@section('content')
<div class="layout art-l">
  <article class="card art">
    <header class="art-h">
      @if($post->category)<a class="tag" href="{{ route('blog.index', ['cat' => $post->category->slug]) }}">{{ $post->category->name }}</a>@endif
      <h1>{{ $post->title }}</h1>
      <div class="meta"><span><i class="ic i-cal"></i><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at?->locale('ar')->translatedFormat('j F Y') }}</time></span>@if($updated)<span>آخر تحديث: <time datetime="{{ $updated->toIso8601String() }}">{{ $updated->locale('ar')->translatedFormat('j F Y') }}</time></span>@endif<span><i class="ic i-clock"></i>{{ $mins }} {{ $mins > 2 ? 'دقايق' : 'دقيقة' }} قراءة</span></div>
    </header>
    @if($post->excerpt)<div class="tldr"><b>الخلاصة</b><p>{{ strip_tags($post->excerpt) }}</p></div>@endif
    @if($post->cover)<img class="art-c" src="{{ $post->cover }}" alt="{{ $post->title }}" width="1200" height="630" fetchpriority="high">@endif
    @include('partials.ad', ['key' => 'post_top'])
    @if($toc)
    <nav class="toc" aria-label="محتويات المقال"><details open><summary>محتويات المقال</summary><ol>@foreach($toc as [$id, $t])<li><a href="#{{ $id }}">{{ $t }}</a></li>@endforeach</ol></details></nav>
    @endif
    @php($parts = \App\Support\AdSplit::half($body))
    <div class="prose">{!! $parts[0] !!}</div>
    @if($parts[1] !== '')@include('partials.ad', ['key' => 'post_middle'])<div class="prose">{!! $parts[1] !!}</div>@endif
    @include('partials.ad', ['key' => 'post_bottom'])
    <div class="art-f">
      <span>شارك المقال:</span>
      <a class="btn line" href="https://wa.me/?text={{ urlencode($post->title.' '.$post->url()) }}" target="_blank" rel="noopener">واتساب</a>
      <a class="btn line" href="https://t.me/share/url?url={{ urlencode($post->url()) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener">تليجرام</a>
      <a class="btn line" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($post->url()) }}" target="_blank" rel="noopener">فيسبوك</a>
    </div>
  </article>
  <aside class="side">
    <div class="card promo dark"><b>بتدوّر على شغل؟</b><p>شوف أحدث الوظايف في السعودية والخليج ومصر، وقدّم مجانًا.</p><a class="btn block" href="{{ route('jobs.index') }}">تصفّح الوظايف</a></div>
    @if($related->isNotEmpty())
      <div class="card"><b class="side-h">مقالات ذات صلة</b><ul class="rel">
        @foreach($related as $r)<li><a href="{{ $r->url() }}">@if($r->cover)<img src="{{ $r->cover }}" alt="{{ $r->title }}" width="72" height="54" loading="lazy">@else<span class="ph"><i class="ic i-file"></i></span>@endif<span>{{ $r->title }}</span></a></li>@endforeach
      </ul></div>
    @endif
    @include('partials.ad', ['key' => 'post_sidebar'])
  </aside>
</div>
<div class="sec">@include('partials.alert-box', ['alertFor' => ['label' => 'الوظايف الجديدة']])</div>
@endsection
