@extends('admin.layout', ['title' => 'تقارير الإعلانات'])
@section('content')
<form class="filters" method="get">
  <select name="slot" aria-label="المكان" onchange="this.form.submit()"><option value="">كل الأماكن</option>
    @foreach($slots as $s)<option value="{{ $s->id }}" @selected($slotId === $s->id)>{{ $s->name }}</option>@endforeach</select>
  <select name="days" aria-label="المدة" onchange="this.form.submit()">@foreach([7 => 'آخر 7 أيام', 30 => 'آخر 30 يوم', 90 => 'آخر 90 يوم'] as $k => $v)<option value="{{ $k }}" @selected($days === $k)>{{ $v }}</option>@endforeach</select>
</form>
<div class="stats">
  <div class="stat"><b>{{ number_format($total['i']) }}</b>مشاهدة</div>
  <div class="stat"><b>{{ number_format($total['c']) }}</b>ضغطة (إعلانات مباشرة)</div>
  <div class="stat"><b>{{ $total['i'] ? number_format($total['c'] / $total['i'] * 100, 2) : 0 }}%</b>نسبة الضغط (CTR)</div>
</div>
@php($max = max(1, $series->max('i')))
<div class="card">
  <h2>المشاهدات يوم بيوم</h2>
  <div style="display:flex;align-items:flex-end;gap:2px;height:160px;direction:ltr;border-bottom:1px solid var(--line)" role="img" aria-label="رسم المشاهدات اليومية">
    @foreach($series as $d)
      <div title="{{ $d['day'] }}: {{ $d['i'] }} مشاهدة، {{ $d['c'] }} ضغطة" style="flex:1;min-width:2px;background:#105DC7;border-radius:3px 3px 0 0;height:{{ max(1, round($d['i'] / $max * 100)) }}%;opacity:{{ $d['i'] ? 1 : .15 }}"></div>
    @endforeach
  </div>
  <div class="small muted" style="display:flex;justify-content:space-between;direction:ltr;margin-top:4px"><span>{{ $series->first()['day'] }}</span><span>{{ $series->last()['day'] }}</span></div>
  <p class="small muted" style="margin-bottom:0">المشاهدة بتتحسب لما نص الإعلان على الأقل يظهر قدام الزائر. ضغطات AdSense مابنقدرش نعدّها (جوجل بتعرضها في حساب AdSense نفسه).</p>
</div>
<div class="tbl"><table>
  <tr><th>المكان</th><th>النوع</th><th>مشاهدات</th><th>ضغطات</th><th>CTR</th></tr>
  @foreach($slots as $s)
    @php($t = $perSlot[$s->id] ?? null)
    <tr>
      <td><a href="?slot={{ $s->id }}&days={{ $days }}">{{ $s->name }}</a></td>
      <td>{{ ['none' => 'مقفول', 'adsense' => 'AdSense', 'direct' => 'مباشر'][$s->provider] ?? $s->provider }}</td>
      <td>{{ number_format($t->i ?? 0) }}</td>
      <td>{{ $s->provider === 'adsense' ? '—' : number_format($t->c ?? 0) }}</td>
      <td>{{ ($t->i ?? 0) && $s->provider !== 'adsense' ? number_format($t->c / $t->i * 100, 2).'%' : '—' }}</td>
    </tr>
  @endforeach
</table></div>
@endsection
