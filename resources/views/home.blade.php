@extends('layouts.app', ['schema' => $schema])

@php
  // صور الدول في public/images/countries/{slug}.avif (مرفوعة على السيرفر بس، ولو مش موجودة بيظهر لون الكحلي)
  $img = fn ($slug) => file_exists(public_path("images/countries/{$slug}.avif")) ? asset("images/countries/{$slug}.avif") : null;
  // أيقونة التخصص من اسمه، عشان الأسماء جاية من الووردبريس
  $fieldIcon = function ($name) {
      foreach (['i-cap' => 'تعليم|معلم|تدريس', 'i-tool' => 'هندس|فني|صيانة|مقاول', 'i-code' => 'تقني|برمج|معلومات|IT', 'i-cash' => 'محاسب|مالي|بنك', 'i-trend' => 'مبيعات|تسويق|تجار', 'i-heart' => 'طب|تمريض|صح|صيدل', 'i-bldg' => 'حكوم|إدار|ادار', 'i-truck' => 'نقل|سائق|لوجست|توصيل'] as $ic => $re) {
          if (preg_match("/{$re}/u", $name)) return $ic;
      }
      return 'i-brief';
  };
  $heroImg = $top ? $img($top->slug) : null;
  $tg = config('wazafna.social.telegram');
@endphp

@section('content')
<section class="hero{{ $heroImg ? ' has-img' : '' }}" @if($heroImg) style="--bg:url('{{ $heroImg }}')" @endif>
  <div class="wrap hero-g">
    <div>
      @if($todayCount)<span class="live"><i></i>+{{ number_format($todayCount) }} وظيفة جديدة النهارده</span>@endif
      <h1>وظيفتك الجاية في <em>السعودية والخليج ومصر</em></h1>
      <p>{{ number_format($openCount) }} وظيفة متاحة في {{ number_format($cityCount) }} مدينة، من شركات موثّقة وبتتحدث كل يوم.</p>
      <form class="hsearch" action="{{ route('jobs.index') }}" method="get" role="search">
        <div class="f"><label for="q">الوظيفة</label><span><i class="ic i-search"></i><input id="q" name="q" type="search" placeholder="المسمى الوظيفي أو الشركة" autocomplete="off" enterkeyhint="search"></span></div>
        <div class="f"><label for="place">المكان</label><span><i class="ic i-pin"></i><select id="place" name="place">
          <option value="">كل الدول</option>
          @foreach($countries as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach
          @if($top && $cities->isNotEmpty())<optgroup label="مدن {{ $top->name }}">@foreach($cities as $city)<option value="{{ $city->slug }}">{{ $city->name }}</option>@endforeach</optgroup>@endif
        </select></span></div>
        <button class="btn lg" type="submit">ابحث عن وظيفة</button>
      </form>
      <div class="quick"><span>الأكثر بحثًا:</span>
        @foreach($fields->take(5) as $field)<a href="{{ $field->url() }}">{{ $field->name }}</a>@endforeach
      </div>
    </div>
    <aside class="hero-side" aria-label="ملخص">
      @if($j = $latest->first())
        <a class="mini" href="{{ $j->url() }}"><small><i class="ic i-clock"></i>آخر وظيفة اتنشرت</small><b>{{ \Illuminate\Support\Str::limit($j->title, 60) }}</b><span>{{ $j->company?->name }}@if($j->placeLabel()) · {{ $j->placeLabel() }}@endif</span></a>
      @endif
      <div class="kpis">
        <div><b>{{ number_format($openCount) }}</b><span>وظيفة متاحة</span></div>
        <div><b>{{ number_format($companyCount) }}</b><span>شركة</span></div>
        <div><b>{{ number_format($cityCount) }}</b><span>مدينة</span></div>
      </div>
    </aside>
  </div>
</section>

@if($countries->count() > 1)
<section class="sec">
  <div class="sec-h"><div><h2>اختار الدولة اللي تهمك</h2><p>وظايف كل دولة في صفحة لوحدها</p></div></div>
  <div class="ctry">
    @foreach($countries as $c)
      <a href="{{ route('jobs.place', $c->slug) }}" @if($u = $img($c->slug)) style="--bg:url('{{ $u }}')" @endif><span class="cc">{{ $c->code }}</span><b>{{ $c->name }}</b><small>{{ number_format($c->jobs_count) }} وظيفة</small></a>
    @endforeach
  </div>
</section>
@endif

@if($top && $cities->isNotEmpty())
<section class="sec">
  <div class="sec-h"><div><h2>مدن {{ $top->name }}</h2><p>أكتر المدن اللي فيها وظايف دلوقتي</p></div><a class="more" href="{{ route('jobs.place', $top->slug) }}">كل وظائف {{ $top->name }}<i class="ic i-back"></i></a></div>
  <div class="grid g4">
    @foreach($cities->take(8) as $city)
      <a class="pill city" href="{{ route('jobs.place', $city->slug) }}"><i class="ic i-pin"></i><span>وظائف {{ $city->name }}</span><small>{{ $city->jobs_count }}</small></a>
    @endforeach
  </div>
  @if($cities->count() > 8)<div class="chips more-cities">@foreach($cities->slice(8) as $city)<a href="{{ route('jobs.place', $city->slug) }}">{{ $city->name }}</a>@endforeach</div>@endif
</section>
@endif

<section class="sec">
  <div class="sec-h"><div><h2>أحدث الوظائف</h2><p>اتنشرت في آخر ساعات</p></div><a class="more" href="{{ route('jobs.index') }}">كل الوظائف<i class="ic i-back"></i></a></div>
  <div class="layout">
    <div class="tabset">
      @if($featured->isNotEmpty())
      <div class="tabs" role="group" aria-label="فرز الوظائف">
        <input type="radio" name="jt" id="jt1" class="sr" checked><label for="jt1">الأحدث</label>
        <input type="radio" name="jt" id="jt2" class="sr"><label for="jt2">مميزة</label>
      </div>
      @endif
      <div class="list tp1">@foreach($latest->take(10) as $job) @include('partials.job-card') @endforeach</div>
      @if($featured->isNotEmpty())<div class="list tp2">@foreach($featured as $job) @include('partials.job-card') @endforeach</div>@endif
      <p class="all"><a class="btn line" href="{{ route('jobs.index') }}">اعرض كل الوظائف ({{ number_format($openCount) }})</a></p>
    </div>
    <aside class="side">
      <div class="card promo"><span class="ico"><i class="ic i-bell"></i></span><b>خلّي الوظايف تيجي لحد عندك</b><p>نبعتلك الجديد في مجالك على الإيميل أو تليجرام أول بأول.</p>
        <a class="btn block" href="#alert-box">فعّل تنبيه بالإيميل</a>@if($tg)<a class="btn line block" href="{{ $tg }}" target="_blank" rel="noopener"><i class="ic i-send"></i>تابع قناة تليجرام</a>@endif</div>
      @if($fields->isNotEmpty())
      <div class="card"><b class="side-h">الأكثر طلبًا دلوقتي</b><ul class="rank">
        @foreach($fields->take(6) as $field)<li><a href="{{ $field->url() }}"><i class="ic {{ $fieldIcon($field->name) }}"></i>{{ $field->name }}<small>{{ $field->jobs_count }}</small></a></li>@endforeach
      </ul></div>
      @endif
      <div class="card promo dark"><b>بتدوّر على موظفين؟</b><p>انشر وظيفتك وتوصل لآلاف الباحثين في السعودية والخليج ومصر.</p><a class="btn block" href="{{ route('employers') }}">انشر وظيفة</a></div>
    </aside>
  </div>
</section>

@include('partials.ad', ['key' => 'home_middle'])

@if($fields->isNotEmpty())
<section class="sec">
  <div class="sec-h"><div><h2>تصفّح حسب التخصص</h2><p>اختار مجالك وشوف كل الوظايف المتاحة فيه</p></div></div>
  <div class="grid g4 fields">
    @foreach($fields as $field)
      <a class="fcard t{{ $loop->index % 4 }}" href="{{ $field->url() }}"><span class="fi"><i class="ic {{ $fieldIcon($field->name) }}"></i></span><b>{{ $field->name }}</b><small>{{ $field->jobs_count }} وظيفة</small></a>
    @endforeach
  </div>
</section>
@endif

<section class="sec band">
  <div><b>وظايف جديدة كل يوم على تليجرام وواتساب</b><p>انضم لأكتر من قناة وخليك أول واحد يقدّم.</p></div>
  <div class="band-a">@if($tg)<a class="btn" href="{{ $tg }}" target="_blank" rel="noopener"><i class="ic i-send"></i>قناة تليجرام</a>@endif @if($wa = config('wazafna.social.whatsapp'))<a class="btn line" href="{{ $wa }}" target="_blank" rel="noopener">قناة واتساب</a>@endif</div>
</section>

@if($companies->isNotEmpty())
<section class="sec">
  <div class="sec-h"><div><h2>شركات بتوظف دلوقتي</h2><p>شركات موثّقة نزّلت وظايف على وظفنا</p></div><a class="more" href="{{ route('companies.index') }}">كل الشركات<i class="ic i-back"></i></a></div>
  <div class="grid g4">
    @foreach($companies as $company)
      <a class="card cocard" href="{{ $company->url() }}">@if($company->logo)<span class="logo-box"><img src="{{ $company->logo }}" alt="" width="52" height="52" loading="lazy"></span>@else<span class="logo-box mono" aria-hidden="true">{{ mb_substr($company->name, 0, 1) }}</span>@endif<span><b>{{ $company->name }}@if($company->verified)<i class="ic i-check" role="img" aria-label="شركة موثّقة"></i>@endif</b><small>{{ $company->jobs_count }} وظيفة</small></span></a>
    @endforeach
  </div>
</section>
@endif

@if($posts->isNotEmpty())
<section class="sec">
  <div class="sec-h"><div><h2>نصايح للباحثين عن عمل</h2><p>من مقالات وظفنا</p></div><a class="more" href="{{ route('blog.index') }}">كل المقالات<i class="ic i-back"></i></a></div>
  <div class="grid g3">
    @foreach($posts as $post)
      <a class="card post" href="{{ $post->url() }}">@if($post->cover)<img src="{{ $post->cover }}" alt="" width="640" height="336" loading="lazy">@else<span class="ph"><i class="ic i-file"></i></span>@endif<div><h3>{{ $post->title }}</h3><p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $post->excerpt), 110) }}</p></div></a>
    @endforeach
  </div>
</section>
@endif

<div class="sec">@include('partials.alert-box', ['alertFor' => ['label' => 'الوظايف الجديدة']])</div>

@if($tg)
@push('bottom')<a class="fab" href="{{ $tg }}" target="_blank" rel="noopener" aria-label="قناة وظفنا على تليجرام"><i class="ic i-send"></i></a>@endpush
@endif
@endsection
