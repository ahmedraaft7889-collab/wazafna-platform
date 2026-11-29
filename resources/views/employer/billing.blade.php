@extends('employer.layout', ['title' => 'الباقة والدفع'])
@section('body')
@if($sub)
<div class="card" style="margin-bottom:18px">
  <div class="muted small">باقتك الحالية</div>
  <h2 style="margin:2px 0">{{ $sub->plan->name }}</h2>
  <div>استخدمت {{ $sub->jobs_used }} من {{ $sub->plan->job_limit }} وظيفة · لحد {{ $sub->ends_at->translatedFormat('j F Y') }}</div>
</div>
@endif
<h2>رقّي باقتك</h2>
@if($inReview)<div class="flash" role="status">عندك تحويل بنراجعه دلوقتي، وهنفعّل الباقة أول ما نأكده.</div>@endif
<div class="plans">
  @foreach($plans as $p)
    @php $price = $egypt ? $p->price_egp : $p->price; @endphp
    <div class="card plan {{ $p->slug === 'pro' ? 'hl' : '' }}">
      <h3>{{ $p->name }}</h3>
      <div class="price">{{ $price ? number_format($price) : 'مجانًا' }}@if($price) <small class="muted" style="font-size:15px">{{ $egypt ? 'جنيه' : 'ريال' }} / {{ $p->period === 'year' ? 'سنة' : 'شهر' }}</small>@endif</div>
      <ul>@foreach((array) $p->features as $f)<li>{{ $f }}</li>@endforeach</ul>
      @if($sub && $sub->plan_id === $p->id)
        <span class="badge good" style="text-align:center;padding:8px">باقتك الحالية</span>
      @elseif($price > 0 && $egypt)
        <a class="btn" href="{{ route('employer.wallet', $p->slug) }}">اشترك بـ {{ number_format($price) }} جنيه</a>
      @elseif($price > 0 && $gulfOnline)
        <form method="post" action="{{ route('employer.checkout', $p->slug) }}">@csrf<button class="btn">اشترك بـ {{ number_format($price) }} ريال</button></form>
      @elseif($price > 0)
        <span class="btn ghost" aria-disabled="true" style="cursor:default">الدفع أونلاين قريبًا</span>
      @endif
    </div>
  @endforeach
</div>
@if($egypt)
<p class="small muted">الدفع بتحويل على المحفظة (فودافون كاش أو أي محفظة أو إنستاباي)، وبنفعّل الباقة بعد ما نراجع التحويل.</p>
@elseif($gulfOnline)
<p class="small muted">الدفع آمن عن طريق Moyasar: مدى، فيزا، ماستركارد، Apple Pay و STC Pay. الأسعار شاملة الضريبة. الباقة الجديدة بتبدأ من وقت الدفع وبتلغي الباقة الحالية.</p>
@else
<p class="small muted">الدفع أونلاين لدول الخليج قريبًا. لحد دلوقتي الباقة المجانية شغالة معاك.</p>
@endif

@if($payments->isNotEmpty())
<h2>المدفوعات</h2>
<div class="tbl"><table>
  <tr><th>التاريخ</th><th>الباقة</th><th>المبلغ</th><th>الحالة</th></tr>
  @foreach($payments as $pay)
    <tr><td>{{ $pay->created_at->format('Y-m-d') }}</td><td>{{ $pay->plan?->name }}</td><td>{{ $pay->amountLabel() }}</td>
      <td><span class="badge {{ ['paid' => 'good', 'initiated' => 'warn', 'review' => 'warn'][$pay->status] ?? 'bad' }}">{{ \App\Models\Payment::STATUSES[$pay->status] ?? $pay->status }}</span>
        @if($pay->status === 'initiated' && $pay->pay_url && $pay->created_at->gt(now()->subDay())) <a href="{{ $pay->pay_url }}">كمّل الدفع</a>@endif
        @if($pay->status === 'failed' && $pay->note)<div class="small muted">{{ $pay->note }}</div>@endif</td></tr>
  @endforeach
</table></div>
@endif
@endsection
