@extends('admin.layout', ['title' => 'أماكن الإعلانات'])
@section('content')
<p class="muted">كل مكان بيحجز ارتفاعه في الصفحة عشان مايحصلش قفز في التصميم (CLS). إعلانات AdSense بتتحمل بعد أول تفاعل من الزائر.</p>
<p><a class="btn ghost" href="{{ route('admin.ads.report') }}">تقرير المشاهدات والضغطات</a></p>
<div class="tbl"><table>
  <tr><th>المكان</th><th>الكود</th><th>النوع</th><th>الارتفاع</th><th>الحالة</th><th>آخر 30 يوم</th><th></th></tr>
  @foreach($slots as $s)
    <tr>
      <td><b>{{ $s->name }}</b></td>
      <td dir="ltr" class="small muted" style="text-align:left">{{ $s->key }}</td>
      <td>{{ ['none' => 'مقفول', 'adsense' => 'AdSense', 'direct' => 'إعلان مباشر'][$s->provider] ?? $s->provider }}</td>
      <td>{{ $s->min_height }}px</td>
      <td>@if($s->active && $s->provider !== 'none')<span class="badge good">شغال</span>@else<span class="badge">مقفول</span>@endif
        @if($s->ends_at)<div class="small muted">لحد {{ $s->ends_at->format('Y-m-d') }}</div>@endif</td>
      <td class="small">@php($t = $totals[$s->id] ?? null){{ number_format($t->i ?? 0) }} مشاهدة@if($s->provider === 'direct') · {{ number_format($t->c ?? 0) }} ضغطة@endif</td>
      <td><a class="btn ghost sm" href="{{ route('admin.ads.edit', $s) }}">عدّل</a></td>
    </tr>
  @endforeach
</table></div>
@endsection
