@extends('layouts.app', ['schema' => $schema])

@section('content')
<section class="hero">
  <div class="wrap">
    <h1>وظيفتك الجاية في السعودية والخليج ومصر</h1>
    <p class="muted">وظائف حقيقية من شركات موثّقة، بتتحدث كل يوم. دوّر بالمسمى أو الشركة وقدّم مجانًا.</p>
    <form class="search" action="{{ route('jobs.index') }}" method="get" role="search">
      <label for="q" class="sr">ابحث عن وظيفة</label>
      <input id="q" name="q" type="search" placeholder="مثلًا: محاسب، معلمة، أرامكو" autocomplete="off">
      <button class="btn" type="submit">ابحث</button>
    </form>
    <div class="stats">
      <span><b>{{ number_format($openCount) }}</b> وظيفة متاحة</span>
      <span><b>{{ number_format($todayCount) }}</b> وظيفة جديدة النهارده</span>
    </div>
  </div>
</section>

@if($featured->isNotEmpty())
  <h2>وظائف مميزة</h2>
  <div class="grid g2">@foreach($featured as $job) @include('partials.job-card') @endforeach</div>
@endif

<h2>أحدث الوظائف</h2>
<div class="grid g2">@foreach($latest as $job) @include('partials.job-card') @endforeach</div>
<p style="text-align:center;margin-top:16px"><a class="btn ghost" href="{{ route('jobs.index') }}">كل الوظائف</a></p>

@include('partials.alert-box', ['alertFor' => ['label' => 'الوظايف الجديدة']])

@include('partials.ad', ['key' => 'home_middle'])

@if($cities->isNotEmpty())
<h2>الوظائف حسب المدينة</h2>
<div class="grid g4">
  @foreach($cities as $city)
    <a class="pill" href="{{ route('jobs.place', $city->slug) }}">وظائف {{ $city->name }} <small>({{ $city->jobs_count }})</small></a>
  @endforeach
</div>
@endif

@if($fields->isNotEmpty())
<h2>الوظائف حسب التخصص</h2>
<div class="grid g4">
  @foreach($fields as $field)
    <a class="pill" href="{{ route('jobs.field', $field->slug) }}">{{ $field->name }} <small>({{ $field->jobs_count }})</small></a>
  @endforeach
</div>
@endif

@if($companies->isNotEmpty())
<h2>شركات بتوظف دلوقتي</h2>
<div class="grid g4">
  @foreach($companies as $company)
    <a class="pill" href="{{ $company->url() }}">{{ $company->name }} <small>({{ $company->jobs_count }} وظيفة)</small></a>
  @endforeach
</div>
@endif

@if($posts->isNotEmpty())
<h2>من المقالات</h2>
<div class="grid g2">
  @foreach($posts as $post)
    <a class="card" href="{{ $post->url() }}"><h3>{{ $post->title }}</h3><p class="muted small">{{ \Illuminate\Support\Str::limit(strip_tags((string) $post->excerpt), 120) }}</p></a>
  @endforeach
</div>
@endif
@endsection
