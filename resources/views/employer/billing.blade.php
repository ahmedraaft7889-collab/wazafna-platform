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
<div class="plans">
  @foreach($plans as $p)
    <div class="card plan {{ $p->slug === 'pro' ? 'hl' : '' }}">
      <h3>{{ $p->name }}</h3>
      <div class="price">{{ $p->price ? number_format($p->price) : 'مجانًا' }}@if($p->price) <small class="muted" style="font-size:15px">{{ $p->currency === 'SAR' ? 'ريال' : $p->currency }} / {{ $p->period === 'year' ? 'سنة' : 'شهر' }}</small>@endif</div>
      <ul>@foreach((array) $p->features as $f)<li>{{ $f }}</li>@endforeach</ul>
      @if($sub && $sub->plan_id === $p->id)
        <span class="badge good" style="text-align:center;padding:8px">باقتك الحالية</span>
      @elseif($p->price > 0)
        <form method="post" action="{{ route('employer.checkout', $p->slug) }}">@csrf<button class="btn">اشترك بـ {{ number_format($p->price) }} ريال</button></form>
      @endif
    </div>
  @endforeach
</div>
<p class="small muted">الدفع آمن عن طريق Moyasar: مدى، فيزا، ماستركارد، Apple Pay و STC Pay. الأسعار شاملة الضريبة. الباقة الجديدة بتبدأ من وقت الدفع وبتلغي الباقة الحالية.</p>

@if($payments->isNotEmpty())
<h2>المدفوعات</h2>
<div class="tbl"><table>
  <tr><th>التاريخ</th><th>الباقة</th><th>المبلغ</th><th>الحالة</th></tr>
  @foreach($payments as $pay)
    <tr><td>{{ $pay->created_at->format('Y-m-d') }}</td><td>{{ $pay->plan?->name }}</td><td>{{ $pay->amountLabel() }}</td>
      <td><span class="badge {{ ['paid' => 'good', 'initiated' => 'warn'][$pay->status] ?? 'bad' }}">{{ \App\Models\Payment::STATUSES[$pay->status] ?? $pay->status }}</span>
        @if($pay->status === 'initiated' && $pay->pay_url && $pay->created_at->gt(now()->subDay())) <a href="{{ $pay->pay_url }}">كمّل الدفع</a>@endif</td></tr>
  @endforeach
</table></div>
@endif
@endsection
