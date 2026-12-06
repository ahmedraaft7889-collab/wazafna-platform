@extends('layouts.app', ['title' => $page->seo_title ?: $page->title, 'description' => $page->seo_description ?: \App\Support\Seo::cutWords(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $page->body)))), 155), 'canonical' => $page->url(), 'crumbs' => [['الرئيسية', route('home')], [$page->title, $page->url()]]])

@section('content')
<section class="band-h pg-h">
  <div>
    <h1>{{ $page->title }}</h1>
    @if($page->updated_at)<p>آخر تحديث: {{ $page->updated_at->locale('ar')->translatedFormat('j F Y') }}</p>@endif
  </div>
</section>
<div class="pg">
  <article class="card prose art">{!! \App\Support\Prose::clean($page->body, $page->title, false, true) !!}</article>
  <aside class="card pg-s">
    <b class="side-h">روابط مهمة</b>
    <ul class="rank">
      @foreach(['about' => 'من نحن', 'contact' => 'تواصل معنا', 'terms' => 'الشروط والأحكام', 'privacy-policy' => 'سياسة الخصوصية'] as $s => $n)
        <li><a href="/{{ $s }}" @if($page->slug === $s) aria-current="page" @endif><i class="ic i-file"></i>{{ $n }}</a></li>
      @endforeach
    </ul>
    <a class="btn block" href="{{ route('jobs.index') }}">تصفّح الوظائف</a>
  </aside>
</div>
@endsection
