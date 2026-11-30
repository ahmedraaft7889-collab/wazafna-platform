<a class="card post{{ !empty($big) ? ' big' : '' }}" href="{{ $post->url() }}">@if($post->cover)<img src="{{ $post->cover }}" alt="{{ $post->title }}" width="640" height="336" @if(!empty($big)) fetchpriority="high" @else loading="lazy" @endif decoding="async">@else<span class="ph"><i class="ic i-file"></i></span>@endif<div>
  <span class="pmeta">@if($post->category)<span class="tag">{{ $post->category->name }}</span>@endif<time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->locale('ar')->translatedFormat('j F Y') }}</time></span>
  <h3>{{ $post->title }}</h3><p>{{ \Illuminate\Support\Str::limit(trim(strip_tags((string) ($post->excerpt ?: $post->body))), !empty($big) ? 220 : 110) }}</p>
  @if(!empty($big))<span class="go">اقرأ المقال<i class="ic i-back"></i></span>@endif
</div></a>
