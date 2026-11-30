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
@section('content')
@include('admin.google._head', ['name' => 'أناليتكس', 'icon' => 'chart'])

@if($ready && $n)
<div class="kpis">
  <div class="kpi">
    <div class="k-top"><span class="k-ic good"><span class="live-dot" style="padding:0;background:none"><i></i></span></span>على الموقع دلوقتي</div>
    <div class="k-n">{{ $realtime ? number_format($realtime['total']) : '—' }}</div>
    <div class="k-foot">آخر 30 دقيقة</div>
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
      <div class="k-foot">@if($ch !== null)<b style="color:var(--{{ $ch >= 0 ? 'green' : 'red' }})">{{ $ch > 0 ? '+' : '' }}{{ $ch }}%</b> عن الـ 28 يوم اللي قبلهم@else أول فترة@endif</div>
    </div>
  @endforeach
</div>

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
    @if($realtime && $realtime['pages'])
    <section class="card">
      <div class="card-h"><h2>بيتفرجوا على إيه دلوقتي</h2></div>
      <ol class="rank">@foreach($realtime['pages'] as $r)@continue(blank($r['d'][0] ?? null))<li><a title="{{ $r['d'][0] }}">{{ $r['d'][0] }}</a><span class="v">{{ (int) $r['m'][0] }} زائر</span></li>@endforeach</ol>
    </section>
    @endif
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
@endsection
