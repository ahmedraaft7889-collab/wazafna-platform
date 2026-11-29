@extends('layouts.app', ['title' => 'مقالات التوظيف والسيرة الذاتية', 'description' => 'نصايح السيرة الذاتية والمقابلات وقوانين العمل في السعودية والخليج ومصر.', 'canonical' => route('blog.index'), 'noindex' => $posts->currentPage() > 1])

@section('content')
<h1>المقالات</h1>
<div class="grid g2">
  @foreach($posts as $post)
    <a class="card" href="{{ $post->url() }}">
      @if($post->cover)<img src="{{ $post->cover }}" alt="{{ $post->title }}" loading="lazy" width="640" height="336" style="border-radius:10px;margin-bottom:8px;aspect-ratio:40/21;object-fit:cover">@endif
      <h3>{{ $post->title }}</h3>
      <p class="muted small">{{ \Illuminate\Support\Str::limit(strip_tags((string) $post->excerpt), 140) }}</p>
    </a>
  @endforeach
</div>
@if($posts->hasPages())
  <nav class="pager">
    @if($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}" rel="prev">السابق</a>@endif
    @if($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}" rel="next">التالي</a>@endif
  </nav>
@endif
@endsection
