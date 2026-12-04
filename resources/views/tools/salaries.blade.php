@extends('layouts.app', [
  'title' => $q !== '' ? "راتب {$q} في {$place} 2026" : 'دليل الرواتب 2026: متوسط الرواتب حسب الوظيفة والمدينة',
  'description' => 'اعرف متوسط الراتب الشهري لأي وظيفة في السعودية والإمارات والكويت وقطر والبحرين وعُمان ومصر، حسب المدينة وسنين الخبرة، من رواتب الوظائف المنشورة على وظفنا.',
  'canonical' => route('tools.salaries'),
  'schema' => $schema,
  'noindex' => $noindex,
])
@php
  $cur = \App\Models\JobListing::CURRENCIES[$currency] ?? $currency;
  $fmt = fn ($v) => number_format($v);
  $bar = fn ($rows) => max(1, max(array_column($rows, 'avg') ?: [1]));
@endphp
@section('content')
<section class="sal-h">
  <h1>دليل الرواتب</h1>
  <p>اعرف متوسط الراتب الشهري لأي وظيفة حسب الدولة والمدينة وسنين الخبرة، قبل ما تقدّم أو تتفاوض.</p>
  <form class="sal-f" method="get" action="{{ route('tools.salaries') }}" role="search">
    <div class="sal-in">
      <label for="sal-q">المسمى الوظيفي</label>
      <input id="sal-q" name="q" value="{{ $q }}" list="sal-list" placeholder="مثلًا: محاسب" autocomplete="off" maxlength="60">
      <datalist id="sal-list">@foreach($suggest as $s)<option value="{{ $s }}">@endforeach</datalist>
    </div>
    <div class="sal-in">
      <label for="sal-c">الدولة</label>
      <select id="sal-c" name="country">
        @foreach($countries as $c => $name)<option value="{{ $c }}" @selected($c === $code)>{{ $name }}</option>@endforeach
      </select>
    </div>
    <button class="btn" type="submit"><i class="ic i-search" aria-hidden="true"></i>اعرف الراتب</button>
  </form>
</section>

<div class="layout" style="margin-top:20px">
<div>
  <section class="card sal-sum" aria-live="polite">
    @if($stats)
      <span class="sal-tag">{{ $q !== '' ? $q : 'كل الوظائف' }} · {{ $place }}</span>
      <div class="sal-big"><b>{{ $fmt($stats['avg']) }}</b> {{ $cur }} <span>متوسط الراتب الشهري</span></div>
      <div class="sal-rng">
        <div><span>النطاق الشائع</span><b>{{ $fmt($stats['low']) }} <small>إلى</small> {{ $fmt($stats['high']) }}</b></div>
        <div><span>الوسيط</span><b>{{ $fmt($stats['median']) }}</b></div>
        <div><span>أقل وأعلى راتب</span><b>{{ $fmt($stats['min']) }} <small>إلى</small> {{ $fmt($stats['max']) }}</b></div>
      </div>
      <p class="small muted" style="margin:12px 0 0">محسوب من {{ $stats['n'] }} {{ $stats['n'] > 10 ? 'وظيفة' : ($stats['n'] > 2 ? 'وظائف' : 'وظيفة') }} منشورة على وظفنا آخر 12 شهر.@if($stats['n'] < 3) الرقم ده تقريبي لأن عدد الوظائف قليل.@endif</p>
    @else
      <span class="sal-tag">{{ $q !== '' ? $q : 'كل الوظائف' }} · {{ $place }}</span>
      <h2 style="margin:8px 0 6px">مالقيناش رواتب منشورة {{ $q !== '' ? "لـ «{$q}»" : '' }} في {{ $place }} لحد دلوقتي</h2>
      <p class="muted" style="margin:0">جرّب اسم أقصر (مثلًا «محاسب» بدل «محاسب عام أول»)، أو اختار دولة تانية، أو اختار تخصص من القائمة تحت.</p>
      @if($byCountry)<p class="muted" style="margin:8px 0 0">الوظيفة دي ليها رواتب في دول تانية، شوف المقارنة تحت.</p>@endif
    @endif
  </section>

  @if($byExp)
  <section class="card sal-box">
    <h2>الراتب حسب سنين الخبرة</h2>
    @php $m = $bar($byExp); @endphp
    @foreach($byExp as $r)<div class="sal-bar"><span>{{ $r['label'] }}</span><i style="--w:{{ round($r['avg'] / $m * 100) }}%"></i><b>{{ $fmt($r['avg']) }} <small>{{ $cur }}</small></b></div>@endforeach
  </section>
  @endif

  @if(count($byCity) > 1)
  <section class="card sal-box">
    <h2>الراتب حسب المدينة في {{ $place }}</h2>
    @php $m = $bar($byCity); @endphp
    @foreach($byCity as $r)<div class="sal-bar"><span>{{ $r['label'] }}</span><i style="--w:{{ round($r['avg'] / $m * 100) }}%"></i><b>{{ $fmt($r['avg']) }} <small>{{ $cur }}</small></b></div>@endforeach
  </section>
  @endif

  @if($byCountry)
  <section class="card sal-box">
    <h2>راتب «{{ $q }}» في كل دولة</h2>
    @php $m = max(1, max(array_column($byCountry, 'usd'))); @endphp
    @foreach($byCountry as $r)<a class="sal-bar" href="{{ route('tools.salaries', ['q' => $q, 'country' => $r['code']]) }}" @if($r['code'] === $code) aria-current="true" @endif><span>{{ $r['label'] }}</span><i style="--w:{{ round($r['usd'] / $m * 100) }}%"></i><b>{{ $fmt($r['avg']) }} <small>{{ \App\Models\JobListing::CURRENCIES[$r['currency']] ?? $r['currency'] }}</small> <small class="muted">≈ ${{ $fmt($r['usd']) }}</small></b></a>@endforeach
    <p class="small muted" style="margin:10px 0 0">المقارنة بالدولار تقريبية، ومابتحسبش فرق تكلفة المعيشة بين الدول.</p>
  </section>
  @endif

  @if($jobs)
  <section class="card sal-box">
    <h2>وظائف متاحة دلوقتي{{ $q !== '' ? " لـ «{$q}»" : '' }}</h2>
    <ul class="sal-jobs">@foreach($jobs as $j)<li><a href="{{ $j['url'] }}">{{ $j['title'] }}</a><span class="small muted">{{ collect([$j['company'], $j['city']])->filter()->join(' · ') }}</span><b>{{ $fmt($j['monthly']) }} <small>{{ \App\Models\JobListing::CURRENCIES[$j['currency']] ?? $j['currency'] }}</small></b></li>@endforeach</ul>
  </section>
  @endif

  @if($fields)
  <section class="card sal-box">
    <h2>متوسط الرواتب حسب التخصص في {{ $place }}</h2>
    <div class="sal-grid">@foreach($fields as $f)<a href="{{ route('tools.salaries', ['q' => $f['label'], 'country' => $code]) }}"><span>{{ $f['label'] }}</span><b>{{ $fmt($f['avg']) }} <small>{{ \App\Models\JobListing::CURRENCIES[$currency] ?? $currency }}</small></b><small class="muted">{{ $f['n'] }} وظيفة</small></a>@endforeach</div>
  </section>
  @endif

  <section class="card sal-box">
    <h2>أسئلة شائعة عن الرواتب</h2>
    @foreach($faq as $f)<details class="sal-faq"><summary>{{ $f['q'] }}</summary><p>{{ $f['a'] }}</p></details>@endforeach
  </section>
</div>

<aside class="side">
  <div class="card">
    <h2 class="side-h">أدلة رواتب تفصيلية</h2>
    <ul class="sal-links">
      <li><a href="/blog/akthr-altkhssat-almtlwba-swq-alaml-alsawdy-dlyl">أكثر التخصصات المطلوبة في السعودية ورواتبها</a></li>
      <li><a href="/blog/mtwst-alrwatb-uae-llwafdyn-walmqymyn">متوسط الرواتب في الإمارات</a></li>
      <li><a href="/blog/mtwst">رواتب المهندسين والمحاسبين في الكويت</a></li>
      <li><a href="/blog/nurse-salaries-qatar-2026">رواتب الممرضين في قطر</a></li>
      <li><a href="/blog/banking-salaries-bahrain-2026">رواتب البنوك في البحرين</a></li>
      <li><a href="/blog/aala-alwzaef-ratba-egypt-dlyl-shaml-lltkhssat">أعلى الوظائف راتبًا في مصر</a></li>
    </ul>
  </div>
  <div class="card" style="margin-top:16px">
    <h2 class="side-h">أدوات تانية</h2>
    <div style="display:grid;gap:8px">
      <a class="btn line" href="{{ route('tools.eos') }}">حاسبة نهاية الخدمة</a>
      <a class="btn line" href="{{ route('tools.cv') }}">أنشئ سيرتك الذاتية</a>
      <a class="btn" href="{{ route('jobs.index') }}">تصفّح الوظائف</a>
    </div>
  </div>
</aside>
</div>
@endsection
