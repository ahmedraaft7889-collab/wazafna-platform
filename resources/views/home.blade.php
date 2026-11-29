@extends('layouts.app', ['schema' => $schema])

@section('content')
<section class="hero">
  <div class="wrap">
    <h1>وظيفتك الجاية في <em>السعودية والخليج ومصر</em></h1>
    <p>وظائف حقيقية من شركات موثّقة، بتتحدث كل يوم. دوّر بالمسمى أو الشركة وقدّم مجانًا.</p>
    <form class="search" action="{{ route('jobs.index') }}" method="get" role="search">
      <i class="ic i-search"></i>
      <label for="q" class="sr">ابحث عن وظيفة</label>
      <input id="q" name="q" type="search" placeholder="المسمى الوظيفي أو اسم الشركة" autocomplete="off" enterkeyhint="search">
      <button class="btn lg" type="submit">ابحث عن وظيفة</button>
    </form>
    <div class="quick">
      <span>الأكثر بحثًا:</span>
      @foreach(\App\Models\Country::where('active', true)->orderBy('sort')->take(5)->get() as $c)
        <a href="{{ route('jobs.place', $c->slug) }}">وظائف {{ $c->name }}</a>
      @endforeach
    </div>
    <div class="stats">
      <div><b>{{ number_format($openCount) }}</b><span>وظيفة متاحة دلوقتي</span></div>
      <div><b>{{ number_format($todayCount) }}</b><span>وظيفة جديدة النهارده</span></div>
      @if($companies->isNotEmpty())<div><b>{{ number_format(\App\Models\Company::count()) }}</b><span>شركة بتوظف معانا</span></div>@endif
    </div>
  </div>
</section>

@if($featured->isNotEmpty())
<section class="sec">
  <div class="sec-h"><div><h2>وظائف مميزة</h2><p>اختيارات الشركات الأكثر طلبًا للتوظيف</p></div></div>
  <div class="grid g2">@foreach($featured as $job) @include('partials.job-card') @endforeach</div>
</section>
@endif

<section class="sec">
  <div class="sec-h"><div><h2>أحدث الوظائف</h2><p>اتنشرت في آخر ساعات</p></div><a class="more" href="{{ route('jobs.index') }}">كل الوظائف<i class="ic i-back"></i></a></div>
  <div class="grid g2">@foreach($latest as $job) @include('partials.job-card') @endforeach</div>
  <p style="text-align:center;margin:24px 0 0"><a class="btn line" href="{{ route('jobs.index') }}">اعرض كل الوظائف ({{ number_format($openCount) }})</a></p>
</section>

<div class="sec">@include('partials.alert-box', ['alertFor' => ['label' => 'الوظايف الجديدة']])</div>

@include('partials.ad', ['key' => 'home_middle'])

@if($cities->isNotEmpty())
<section class="sec">
  <div class="sec-h"><h2>الوظائف حسب المدينة</h2></div>
  <div class="grid g4">
    @foreach($cities as $city)
      <a class="pill" href="{{ route('jobs.place', $city->slug) }}"><span>وظائف {{ $city->name }}</span><small>{{ $city->jobs_count }}</small></a>
    @endforeach
  </div>
</section>
@endif

@if($fields->isNotEmpty())
<section class="sec">
  <div class="sec-h"><h2>الوظائف حسب التخصص</h2></div>
  <div class="grid g4">
    @foreach($fields as $field)
      <a class="pill" href="{{ route('jobs.field', $field->slug) }}"><span>{{ $field->name }}</span><small>{{ $field->jobs_count }}</small></a>
    @endforeach
  </div>
</section>
@endif

@if($companies->isNotEmpty())
<section class="sec">
  <div class="sec-h"><h2>شركات بتوظف دلوقتي</h2><a class="more" href="{{ route('companies.index') }}">كل الشركات<i class="ic i-back"></i></a></div>
  <div class="grid g4">
    @foreach($companies as $company)
      <a class="pill" href="{{ $company->url() }}"><span>{{ $company->name }}</span><small>{{ $company->jobs_count }} وظيفة</small></a>
    @endforeach
  </div>
</section>
@endif

@if($posts->isNotEmpty())
<section class="sec">
  <div class="sec-h"><div><h2>نصايح للباحثين عن عمل</h2><p>من مقالات وظفنا</p></div><a class="more" href="{{ route('blog.index') }}">كل المقالات<i class="ic i-back"></i></a></div>
  <div class="grid g3">
    @foreach($posts as $post)
      <a class="card" href="{{ $post->url() }}"><h3 style="font-size:17px">{{ $post->title }}</h3><p class="muted small" style="margin:8px 0 0">{{ \Illuminate\Support\Str::limit(strip_tags((string) $post->excerpt), 120) }}</p></a>
    @endforeach
  </div>
</section>
@endif
@endsection
