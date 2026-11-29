@extends('layouts.app', [
  'title' => $post->seo_title ?: $post->title,
  'description' => $post->seo_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($post->excerpt ?: $post->body)), 160),
  'canonical' => $post->url(),
  'ogType' => 'article',
  'ogImage' => $post->cover,
  'schema' => $schema,
])

@section('content')
<div class="layout">
  <article>
    <h1>{{ $post->title }}</h1>
    <p class="meta"><time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at?->locale('ar')->translatedFormat('j F Y') }}</time>
      @if($post->category)<span>{{ $post->category->name }}</span>@endif</p>
    @if($post->cover)<img src="{{ $post->cover }}" alt="{{ $post->title }}" width="1200" height="630" fetchpriority="high" style="border-radius:12px;margin:12px 0">@endif
    @include('partials.ad', ['key' => 'post_top'])
    <div class="prose">{!! $post->body !!}</div>
  </article>
  <aside>
    @include('partials.ad', ['key' => 'post_sidebar'])
    @if($related->isNotEmpty())
      <div class="card"><h3>مقالات ذات صلة</h3><ul>
        @foreach($related as $r)<li><a href="{{ $r->url() }}">{{ $r->title }}</a></li>@endforeach
      </ul></div>
    @endif
  </aside>
</div>
@endsection
