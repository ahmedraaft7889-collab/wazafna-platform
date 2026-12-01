@extends('admin.layout', ['title' => 'أناليتكس'])
@php
  use App\Support\GoogleLabels as L;
  $n = $totals['now'] ?? null; $p = $totals['prev'] ?? null;
  $max = max(1, collect($daily)->max('users'));
  $srcTotal = max(1, collect($sources)->sum(fn ($r) => $r['m'][0]));
  $devTotal = max(1, collect($devices)->sum(fn ($r) => $r['m'][0]));
  $dur = fn ($s) => sprintf('%d:%02d', intdiv((int) $s, 60), (int) $s % 60);
@endphp
@section('subtitle')آخر 28 يوم @if($at)· اتحدث {{ $at->diffForHumans() }}@endif @endsection
@section('actions')
  @if($ready)<form method="post" action="{{ route('admin.google.refresh') }}">@csrf<button class="btn ghost"><i class="i i-clock"></i><span class="lbl">حدّث من جوجل</span></button></form>@endif
  <a class="btn ghost" href="https://analytics.google.com/analytics/web/#/p{{ preg_replace('/\D/', '', config('services.google.ga4_property')) }}/reports/intelligenthome" target="_blank" rel="noopener"><i class="i i-external"></i><span class="lbl">افتح في جوجل</span></a>
@endsection
@push('scripts')<script src="{{ asset('assets/admin-map.js') }}?v={{ @filemtime(public_path('assets/admin-map.js')) }}"></script>@endpush
@section('content')
@include('admin.google._head', ['name' => 'أناليتكس', 'icon' => 'chart'])

@if($ready && $n)
<nav class="seg" aria-label="فترة الأرقام" style="margin-bottom:14px">
  @foreach($periods as $key => [$plabel])
    <a href="{{ route('admin.google.ga', $key === '28d' ? [] : ['period' => $key]) }}" @if($period === $key) aria-current="page" @endif>{{ $plabel }}</a>
  @endforeach
</nav>
<div class="kpis">
  <div class="kpi">
    <div class="k-top"><span class="k-ic good"><span class="live-dot" style="padding:0;background:none"><i></i></span></span>على الموقع دلوقتي</div>
    <div class="k-n">{{ $realtime ? number_format($realtime['total']) : '—' }}</div>
    <div class="k-foot">آخر 30 دقيقة · بيتحدث لحظي</div>
  </div>
  @foreach([
    ['الزوار', 'activeUsers', 'i-users', fn ($v) => number_format($v)],
    ['مشاهدات الصفحات', 'screenPageViews', 'i-eye', fn ($v) => number_format($v)],
    ['الجلسات', 'sessions', 'i-activity', fn ($v) => number_format($v)],
  ] as [$label, $m, $icon, $fmt])
    @php $ch = L::change($n[$m], $p[$m] ?? 0); @endphp
    <div class="kpi">
      <div class="k-top"><span class="k-ic"><i class="i {{ $icon }}"></i></span>{{ $label }}</div>
      <div class="k-n">{{ $fmt($n[$m]) }}</div>
      <div class="k-foot">@if($ch !== null)<b style="color:var(--{{ $ch >= 0 ? 'green' : 'red' }})">{{ $ch > 0 ? '+' : '' }}{{ $ch }}%</b> {{ $periods[$period][1] }}@else أول فترة@endif</div>
    </div>
  @endforeach
</div>

@php
  $geo = ['range' => $cities, 'live' => $realtime['cities'] ?? []];
@endphp
<section class="card geo-card">
  <div class="card-h geo-h">
    <h2>خريطة الزوار</h2>
    <div class="seg" role="group" aria-label="الفترة">
      <button type="button" data-geo-mode="range" aria-pressed="true">آخر 28 يوم</button>
      <button type="button" data-geo-mode="live" aria-pressed="false"><span class="live-dot" style="padding:0;background:none"><i></i></span>دلوقتي</button>
    </div>
  </div>
  <div class="geo-wrap">
    <div>
      <div class="geo-bar">
        <span class="muted small" id="geo-sum"></span>
        <span class="geo-regions"><button type="button" data-geo-region="gulf">الخليج</button><button type="button" data-geo-region="me">الشرق الأوسط</button><button type="button" data-geo-region="world">العالم</button></span>
      </div>
      <div id="geo-map" class="geo-map" data-live-keep data-src="{{ asset('assets/world-map.svg') }}?v={{ @filemtime(public_path('assets/world-map.svg')) }}"></div>
      <div class="geo-legend muted small"><span><i class="lg-dot"></i>مدينة (الدايرة أكبر = زوار أكتر)</span><span><i class="lg-dot cc"></i>دولة ومدينتها مش معروفة</span><span>اسحب للتحريك، والعجلة أو الصباعين للتقريب</span></div>
    </div>
    <div class="geo-side">
      <h3 class="small muted" style="margin:0 0 6px">أكتر الأماكن</h3>
      <ol class="geo-list" id="geo-list"></ol>
    </div>
  </div>
  <script type="application/json" id="geo-data">@json($geo)</script>
</section>

@if($realtime)
@php $rtMax = max(1, max($realtime['minutes'] ?? [0])); @endphp
<section class="card">
  <div class="card-h"><h2>دلوقتي على الموقع</h2><span class="live-dot"><i></i>لحظي</span></div>
  <div class="dash" style="gap:24px">
    <div>
      <div class="chart-sum"><div><b>{{ number_format($realtime['total']) }}</b><span>زائر في آخر 30 دقيقة</span></div><div><b>{{ number_format(end($realtime['minutes']) ?: 0) }}</b><span>آخر دقيقة</span></div></div>
      <div class="chart" style="height:110px" role="img" aria-label="الزوار في كل دقيقة آخر 30 دقيقة">
        @foreach($realtime['minutes'] ?? [] as $i => $v)
          <div class="bar {{ $loop->last ? 'today' : '' }}" tabindex="0"><span style="height:{{ max(1, round($v / $rtMax * 100)) }}%"></span><em class="tip" style="font-style:normal">{{ $loop->last ? 'الدقيقة دي' : 'من '.(29 - $i).' دقيقة' }}: {{ $v }} زائر</em></div>
        @endforeach
      </div>
      <div class="chart-x" aria-hidden="true"><span style="text-align:right">قبل 30 دقيقة</span><span style="text-align:left">دلوقتي</span></div>
      @php $rtPages = collect($realtime['pages'])->filter(fn ($r) => filled($r['d'][0] ?? null)); @endphp
      @if($rtPages->isNotEmpty())
        <h3 class="small muted" style="margin:16px 0 4px">بيتفرجوا على إيه</h3>
        <ol class="rank">@foreach($rtPages as $r)<li><a title="{{ $r['d'][0] }}">{{ $r['d'][0] }}</a><span class="v">{{ (int) $r['m'][0] }} زائر</span></li>@endforeach</ol>
      @endif
    </div>
    <div>
      <h3 class="small muted" style="margin:0 0 4px">منين</h3>
      <ol class="rank">@forelse($realtime['countries'] ?? [] as $c)<li><a>{{ L::country($c['d'][0] ?? '', $c['d'][1] ?? null) }}</a><span class="v">{{ (int) $c['m'][0] }}</span></li>@empty<li class="empty" style="display:block">مفيش حد دلوقتي.</li>@endforelse</ol>
      <h3 class="small muted" style="margin:16px 0 4px">بأنهي جهاز</h3>
      <ol class="rank">@foreach($realtime['devices'] ?? [] as $d)<li><a>{{ L::device($d['d'][0] ?? '') }}</a><span class="v">{{ (int) $d['m'][0] }}</span></li>@endforeach</ol>
    </div>
  </div>
</section>
@endif

<section class="card">
  <div class="card-h"><h2>الزوار كل يوم</h2></div>
  <div class="chart-sum">
    <div><b>{{ number_format($n['newUsers']) }}</b><span>زوار جداد</span></div>
    <div><b>{{ $dur($n['averageSessionDuration']) }}</b><span>متوسط القعدة (دقيقة)</span></div>
    <div><b>{{ round($n['engagementRate'] * 100) }}%</b><span>نسبة التفاعل</span></div>
  </div>
  <div class="chart" role="img" aria-label="عدد الزوار كل يوم آخر 28 يوم">
    @foreach($daily as $d)
      @php $dt = \Illuminate\Support\Carbon::parse($d['date']); @endphp
      <div class="bar {{ $loop->last ? 'today' : '' }}" tabindex="0"><span style="height:{{ max(1, round($d['users'] / $max * 100)) }}%"></span><em class="tip" style="font-style:normal">{{ $dt->translatedFormat('l j M') }}: {{ number_format($d['users']) }} زائر · {{ number_format($d['views']) }} مشاهدة</em></div>
    @endforeach
  </div>
  <div class="chart-x" aria-hidden="true">@foreach($daily as $d)<span>{{ $loop->index % 3 === 0 || $loop->last ? \Illuminate\Support\Carbon::parse($d['date'])->format('j') : '' }}</span>@endforeach</div>
</section>

<div class="dash">
  <div>
    <section class="card">
      <div class="card-h"><h2>أكتر الصفحات زيارة</h2></div>
      <div class="tbl"><table>
        <tr><th>الصفحة</th><th>مشاهدات</th><th>زوار</th></tr>
        @forelse($pages as $pg)
          <tr><td style="max-width:360px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><a href="{{ url($pg['d'][0]) }}" target="_blank" rel="noopener" title="{{ urldecode($pg['d'][0]) }}">{{ \Illuminate\Support\Str::limit(trim(str_replace(['| وظفنا', '- وظفنا'], '', $pg['d'][1])) ?: urldecode($pg['d'][0]), 70) }}</a></td><td>{{ number_format($pg['m'][0]) }}</td><td>{{ number_format($pg['m'][1]) }}</td></tr>
        @empty
          <tr><td colspan="3" class="empty">لسه مفيش صفحات.</td></tr>
        @endforelse
      </table></div>
    </section>
  </div>
  <div>
    <section class="card">
      <div class="card-h"><h2>الزوار جايين منين</h2></div>
      <ul class="tasks">
        @forelse($sources as $s)
          @php $pct = round($s['m'][0] / $srcTotal * 100); @endphp
          <li><div class="t-body"><div>{{ L::channel($s['d'][0]) }}</div><div class="meter"><i class="ok" style="width:{{ $pct }}%"></i></div></div><span class="t-n">{{ $pct }}%</span></li>
        @empty<li class="empty" style="display:block">مفيش بيانات.</li>@endforelse
      </ul>
    </section>
    <section class="card">
      <div class="card-h"><h2>أكتر المواقع اللي بتبعتلنا زوار</h2></div>
      <ol class="rank">
        @forelse($referrers as $r)<li><a dir="ltr" style="text-align:left">{{ $r['d'][0] === '(direct)' ? 'مباشر' : $r['d'][0] }}</a><span class="v">{{ number_format($r['m'][0]) }} جلسة</span></li>
        @empty<li class="empty" style="display:block">مفيش بيانات.</li>@endforelse
      </ol>
    </section>
    <section class="card">
      <div class="card-h"><h2>الدول</h2></div>
      <ol class="rank">
        @forelse($countries as $c)<li><a>{{ L::country($c['d'][0], $c['d'][1]) }}</a><span class="v">{{ number_format($c['m'][0]) }} زائر</span></li>
        @empty<li class="empty" style="display:block">مفيش بيانات.</li>@endforelse
      </ol>
    </section>
    <section class="card">
      <div class="card-h"><h2>الأجهزة</h2></div>
      <ul class="tasks">
        @foreach($devices as $d)
          @php $pct = round($d['m'][0] / $devTotal * 100); @endphp
          <li><div class="t-body"><div>{{ L::device($d['d'][0]) }}</div><div class="meter"><i class="ok" style="width:{{ $pct }}%"></i></div></div><span class="t-n">{{ $pct }}%</span></li>
        @endforeach
      </ul>
    </section>
  </div>
</div>
@endif
@if($ready && $ai !== null)
<section class="card">
  <div class="card-h"><h2>زيارات من الذكاء الاصطناعي</h2><span class="muted small">ChatGPT وPerplexity وGemini وCopilot وغيرهم · آخر 28 يوم</span></div>
  @if($ai['total'])
    <div class="chart-sum"><div><b>{{ number_format($ai['total']) }}</b><span>زيارة</span></div></div>
    <div class="dash">
      <div><ul class="tasks">
        @php $aiMax = max(1, max($ai['tools'])); @endphp
        @foreach($ai['tools'] as $name => $n)
          <li><div class="t-body"><div>{{ $name }}</div><div class="meter"><i class="ok" style="width:{{ round($n / $aiMax * 100) }}%"></i></div></div><span class="t-n">{{ number_format($n) }}</span></li>
        @endforeach
      </ul></div>
      <div><ol class="rank">
        @foreach($ai['pages'] as $page => $n)<li><a href="{{ url($page) }}" target="_blank" rel="noopener" dir="ltr" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ urldecode($page) }}</a><span class="v">{{ number_format($n) }}</span></li>@endforeach
      </ol></div>
    </div>
  @else
    <p class="muted" style="margin:0">لسه مفيش زيارات جاية من أدوات الذكاء الاصطناعي. الرقم ده هيبدأ يظهر لما ChatGPT وغيره يبدأوا يقترحوا وظفنا في إجاباتهم.</p>
  @endif
</section>
@endif
@endsection
