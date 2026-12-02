@extends('layouts.app', [
  'title' => $seoTitle, 'description' => $seoDescription, 'canonical' => $canonical, 'noindex' => $noindex,
  'schema' => \App\Support\Seo::graph(\App\Support\Seo::organization(), \App\Support\Seo::breadcrumbs($crumbs), \App\Support\Seo::itemList($jobs->items()) ?? []),
  'hideCrumbs' => true,
])

@php
  $hl = $hl ?? null;
  $title = $hl && str_contains($heading, $hl) ? str_replace(e($hl), '<em>'.e($hl).'</em>', e($heading)) : e($heading);
  $qs = fn (array $over) => $action.'?'.http_build_query(array_filter(array_merge(request()->except('page'), $over), fn ($v) => $v !== null && $v !== '' && $v !== []));
@endphp

@section('content')
<section class="lh">
  <nav class="crumbs" aria-label="مسار التنقل">@foreach($crumbs as [$name, $link])<span>@if(!$loop->last)<a href="{{ $link }}">{{ $name }}</a>@else{{ \Illuminate\Support\Str::limit($name, 60) }}@endif</span>@endforeach</nav>
  <h1>{!! $title !!}</h1>
  <p class="lh-m"><b>{{ number_format($jobs->total()) }}</b> وظيفة متاحة @if($latestAt)<span class="dot"></span>آخر وظيفة نزلت {{ $latestAt->locale('ar')->diffForHumans() }}@endif</p>
  @if($showSearch)@include('partials.job-search', ['light' => true, 'sel' => ($sel ?? []) + ['q' => request('q')]])@endif
  <nav class="cchips" aria-label="الدول">
    <a href="{{ $allUrl }}" @if(!collect($chips)->firstWhere('on', true)) aria-current="page" @endif><span class="cc">●</span>كل الدول<small>{{ number_format($allCount) }}</small></a>
    @foreach($chips as $c)<a href="{{ $c['url'] }}" @if($c['on']) aria-current="page" @endif><span class="cc">{{ $c['code'] }}</span>{{ $c['name'] }}<small>{{ $c['n'] }}</small></a>@endforeach
  </nav>
</section>

@if($intro)<div class="card prose intro">{!! $intro !!}</div>@endif

<div class="jl">
  <aside class="flt">
    <details id="flt" open>
      <summary><span><i class="ic i-sliders"></i>فلترة النتائج @if($filtered)<em class="cnt">{{ count($f['field']) + count($f['type']) + ($f['days'] ? 1 : 0) + ($f['featured'] ? 1 : 0) }}</em>@endif</span>@if($filtered)<a class="clr" href="{{ $qs(['field' => null, 'type' => null, 'days' => null, 'featured' => null, 'sort' => null]) }}">مسح الكل</a>@endif</summary>
      <form method="get" action="{{ $action }}" id="flt-f">
        @foreach(['q', 'country', 'city'] as $k)@if(request($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
        @if($f['sort'] !== 'latest')<input type="hidden" name="sort" value="{{ $f['sort'] }}">@endif
        @if($facetFields->isNotEmpty())
        <details class="fg" open><summary>التخصص</summary><div class="opts">
          @foreach($facetFields as $o)<label><input type="checkbox" name="field[]" value="{{ $o['slug'] }}" @checked(in_array($o['slug'], $f['field']))><span>{{ $o['name'] }}</span><small>{{ $o['n'] }}</small></label>@endforeach
        </div></details>
        @endif
        <details class="fg" open><summary>نوع الدوام</summary><div class="opts">
          @foreach(\App\Models\JobListing::TYPES as $k => $label)@php($n = (int) ($typeCounts[$k] ?? 0))
            @if($n || in_array($k, $f['type']))<label><input type="checkbox" name="type[]" value="{{ $k }}" @checked(in_array($k, $f['type']))><span>{{ $label }}</span><small>{{ $n }}</small></label>@endif
          @endforeach
        </div></details>
        <details class="fg" @if($f['days']) open @endif><summary>تاريخ النشر</summary><div class="opts">
          @foreach([0 => 'أي وقت', 1 => 'آخر 24 ساعة', 3 => 'آخر 3 أيام', 7 => 'آخر أسبوع', 30 => 'آخر شهر'] as $d => $label)<label><input type="radio" name="days" value="{{ $d ?: '' }}" @checked($f['days'] === $d)><span>{{ $label }}</span></label>@endforeach
        </div></details>
        <label class="tgl"><span>الوظائف المميزة بس</span><input type="checkbox" name="featured" value="1" @checked($f['featured']) role="switch"><i></i></label>
        <noscript><button class="btn block" type="submit">طبّق الفلاتر</button></noscript>
      </form>
    </details>
    @include('partials.ad', ['key' => 'jobs_side'])
  </aside>

  <div class="jr">
    <div class="jr-h">
      <span>@if($jobs->total())عرض <b>{{ $jobs->firstItem() }}–{{ $jobs->lastItem() }}</b> من {{ number_format($jobs->total()) }} وظيفة @else مفيش نتايج @endif</span>
      <label class="sort"><i class="ic i-sort"></i><span class="sr">ترتيب حسب</span>
        <select onchange="location.href=this.value">
          <option value="{{ $qs(['sort' => null]) }}" @selected($f['sort'] === 'latest')>الأحدث</option>
          <option value="{{ $qs(['sort' => 'salary']) }}" @selected($f['sort'] === 'salary')>الأعلى راتبًا</option>
        </select>
      </label>
    </div>

    @include('partials.ad', ['key' => 'jobs_top'])
    @if($jobs->isEmpty())
      <div class="card empty">
        <i class="ic i-search"></i>
        <h2 style="font-size:19px;margin:12px 0 4px">مفيش وظائف بالفلاتر دي دلوقتي</h2>
        <p class="muted" style="margin:0 0 16px">جرّب تشيل فلتر أو تختار دولة تانية.</p>
        <a class="btn" href="{{ $filtered ? $qs(['field' => null, 'type' => null, 'days' => null, 'featured' => null, 'sort' => null]) : route('jobs.index') }}">{{ $filtered ? 'امسح الفلاتر' : 'اعرض أحدث الوظائف' }}</a>
      </div>
    @else
      <div class="list">
        @foreach($jobs as $i => $job)
          @include('partials.job-card')
          @if(($i + 1) % 4 === 0 && ! $loop->last)@include('partials.ad', ['key' => 'list_inline'])@endif
        @endforeach
      </div>
      @if($jobs->hasPages())
        @php($cur = $jobs->currentPage())@php($last = $jobs->lastPage())
        <nav class="pages" aria-label="الصفحات">
          @if($jobs->previousPageUrl())<a href="{{ $jobs->previousPageUrl() }}" rel="prev" aria-label="الصفحة السابقة"><i class="ic i-next"></i></a>@endif
          @foreach(collect([1, $cur - 1, $cur, $cur + 1, $last])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values() as $k => $p)
            @if($k && $p - $prev > 1)<span>…</span>@endif
            <a href="{{ $jobs->url($p) }}" @if($p === $cur) aria-current="page" @endif>{{ $p }}</a>@php($prev = $p)
          @endforeach
          @if($jobs->nextPageUrl())<a href="{{ $jobs->nextPageUrl() }}" rel="next" aria-label="الصفحة التالية"><i class="ic i-back"></i></a>@endif
        </nav>
      @endif
    @endif
    <div class="sec" style="margin-top:24px">@include('partials.alert-box', ['alertFor' => $alertFor ?? []])</div>
  </div>
</div>

<section class="card about-l">
  <h2>عن {{ $heading }}</h2>
  <p class="muted">بتلاقي هنا أحدث {{ $heading }} من شركات موثّقة، وبتتحدث كل يوم. تقدر تفلتر حسب التخصص ونوع الدوام وتاريخ النشر، وتفعّل تنبيه يوصلك أول ما تنزل وظيفة جديدة تناسبك. التقديم على الوظائف مجاني للباحث عن عمل، ووظفنا مابيطلبش أي رسوم مقابل التوظيف.</p>
  <b class="side-h">الوظائف حسب الدولة</b>
  <div class="chips wrap-c">@foreach($chips as $c)<a href="{{ route('jobs.place', $c['slug']) }}">وظائف {{ $c['name'] }} <small>{{ $c['n'] }}</small></a>@endforeach</div>
  @if($browseFields->isNotEmpty())
  <b class="side-h">الوظائف حسب التخصص</b>
  <div class="chips wrap-c">@foreach($browseFields as $bf)<a href="{{ $bf->url() }}">وظائف {{ $bf->name }}</a>@endforeach</div>
  @endif
</section>

<script>(()=>{const f=document.getElementById('flt-f');f&&f.addEventListener('change',()=>f.submit());const d=document.getElementById('flt');if(d&&matchMedia('(max-width:900px)').matches)d.open=false})()</script>
@endsection
