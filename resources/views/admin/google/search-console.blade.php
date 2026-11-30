@extends('admin.layout', ['title' => 'سيرش كونسول'])
@php
  use App\Support\GoogleLabels as L;
  $n = $totals['now'] ?? null; $p = $totals['prev'] ?? null;
  $max = max(1, collect($daily)->max('clicks'));
  $sumImpr = collect($daily)->sum('impr');
  $path = fn ($u) => urldecode(preg_replace('#^https?://[^/]+#', '', $u)) ?: '/';
  $devTotal = max(1, collect($devices)->sum('clicks'));
@endphp
@section('subtitle')آخر 28 يوم @if($at)· اتحدث {{ $at->diffForHumans() }}@endif @endsection
@section('actions')
  @if($ready)<form method="post" action="{{ route('admin.google.refresh') }}">@csrf<button class="btn ghost"><i class="i i-clock"></i><span class="lbl">حدّث من جوجل</span></button></form>@endif
  <a class="btn ghost" href="https://search.google.com/search-console?resource_id={{ urlencode($site) }}" target="_blank" rel="noopener"><i class="i i-external"></i><span class="lbl">افتح في جوجل</span></a>
@endsection
@section('content')
@include('admin.google._head', ['name' => 'سيرش كونسول', 'icon' => 'search'])

@if($ready && $n)
<div class="kpis">
  @foreach([
    ['الضغطات من جوجل', $n['clicks'], $p['clicks'] ?? 0, 'i-search', false, number_format($n['clicks'])],
    ['مرات الظهور', $n['impr'], $p['impr'] ?? 0, 'i-eye', false, number_format($n['impr'])],
    ['نسبة الضغط (CTR)', $n['ctr'], $p['ctr'] ?? 0, 'i-sparkles', false, $n['ctr'].'%'],
    ['متوسط الترتيب', $n['pos'], $p['pos'] ?? 0, 'i-chart', true, $n['pos'] ?: '—'],
  ] as [$label, $v, $pv, $icon, $lowerBetter, $shown])
    @php $ch = L::change($v, $pv); $good = $ch === null ? null : ($lowerBetter ? $ch <= 0 : $ch >= 0); @endphp
    <div class="kpi">
      <div class="k-top"><span class="k-ic"><i class="i {{ $icon }}"></i></span>{{ $label }}</div>
      <div class="k-n">{{ $shown }}</div>
      <div class="k-foot">@if($ch !== null)<b style="color:var(--{{ $good ? 'green' : 'red' }})">{{ $ch > 0 ? '+' : '' }}{{ $ch }}%</b> عن الـ 28 يوم اللي قبلهم@else أول فترة@endif</div>
    </div>
  @endforeach
</div>

<section class="card">
  <div class="card-h"><h2>الضغطات كل يوم</h2></div>
  <div class="chart-sum">
    <div><b>{{ number_format(collect($daily)->sum('clicks')) }}</b><span>ضغطة</span></div>
    <div><b>{{ number_format($sumImpr) }}</b><span>ظهور</span></div>
  </div>
  <div class="chart" role="img" aria-label="الضغطات من جوجل كل يوم آخر 28 يوم">
    @foreach($daily as $d)
      @php $dt = \Illuminate\Support\Carbon::parse($d['date']); @endphp
      <div class="bar {{ $loop->last ? 'today' : '' }}" tabindex="0"><span style="height:{{ max(1, round($d['clicks'] / $max * 100)) }}%"></span><em class="tip" style="font-style:normal">{{ $dt->translatedFormat('l j M') }}: {{ number_format($d['clicks']) }} ضغطة · {{ number_format($d['impr']) }} ظهور</em></div>
    @endforeach
  </div>
  <div class="chart-x" aria-hidden="true">@foreach($daily as $d)<span>{{ $loop->index % 3 === 0 || $loop->last ? \Illuminate\Support\Carbon::parse($d['date'])->format('j') : '' }}</span>@endforeach</div>
  <p class="muted small" style="margin:10px 0 0">آخر يومين أرقامهم لسه بتكمل عند جوجل، فطبيعي يبانوا أقل.</p>
</section>

<section class="card">
  <div class="card-h"><h2>الكلمات اللي الناس بتدوّر بيها</h2></div>
  <div class="tbl"><table>
    <tr><th>الكلمة</th><th>ضغطات</th><th>ظهور</th><th>CTR</th><th>الترتيب</th></tr>
    @forelse($queries as $q)
      <tr><td>{{ $q['k'][0] }}</td><td>{{ number_format($q['clicks']) }}</td><td>{{ number_format($q['impr']) }}</td><td>{{ $q['ctr'] }}%</td><td><span class="badge {{ $q['pos'] <= 10 ? 'good' : ($q['pos'] <= 20 ? 'warn' : '') }}">{{ $q['pos'] }}</span></td></tr>
    @empty
      <tr><td colspan="5" class="empty">لسه مفيش كلمات.</td></tr>
    @endforelse
  </table></div>
</section>

<div class="dash">
  <div>
    <section class="card">
      <div class="card-h"><h2>أكتر الصفحات ضغطًا</h2></div>
      <div class="tbl"><table>
        <tr><th>الصفحة</th><th>ضغطات</th><th>ظهور</th><th>الترتيب</th></tr>
        @forelse($pages as $pg)
          <tr><td style="max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><a href="{{ $pg['k'][0] }}" target="_blank" rel="noopener" dir="ltr" title="{{ $path($pg['k'][0]) }}">{{ $path($pg['k'][0]) }}</a></td><td>{{ number_format($pg['clicks']) }}</td><td>{{ number_format($pg['impr']) }}</td><td>{{ $pg['pos'] }}</td></tr>
        @empty
          <tr><td colspan="4" class="empty">لسه مفيش صفحات.</td></tr>
        @endforelse
      </table></div>
    </section>
  </div>
  <div>
    <section class="card">
      <div class="card-h"><h2>الدول</h2></div>
      <ol class="rank">
        @forelse($countries as $c)<li><a>{{ L::country($c['k'][0]) }}</a><span class="v">{{ number_format($c['clicks']) }} ضغطة</span></li>
        @empty<li class="empty" style="display:block">مفيش بيانات.</li>@endforelse
      </ol>
    </section>
    <section class="card">
      <div class="card-h"><h2>الأجهزة</h2></div>
      <ul class="tasks">
        @foreach($devices as $d)
          @php $pct = round($d['clicks'] / $devTotal * 100); @endphp
          <li><div class="t-body"><div>{{ L::device($d['k'][0]) }}</div><div class="meter"><i class="ok" style="width:{{ $pct }}%"></i></div></div><span class="t-n">{{ $pct }}%</span></li>
        @endforeach
      </ul>
    </section>
  </div>
</div>
@endif
@endsection
