@extends('admin.layout', ['title' => 'المدفوعات والاشتراكات'])
@section('content')
<div class="stats">
  <div class="stat"><b>{{ number_format($revenue['month_egp']) }}</b>جنيه الشهر ده (مصر)</div>
  <div class="stat"><b>{{ number_format($revenue['month_sar']) }}</b>ريال الشهر ده (الخليج)</div>
  <div class="stat"><b>{{ $review->count() }}</b>تحويل مستني مراجعة</div>
  <div class="stat"><b>{{ $active->count() }}</b>اشتراك مدفوع شغال</div>
</div>
@if(!config('wazafna.payments.gulf_online'))<div class="flash">الدفع أونلاين للخليج مقفول (الشركات بتشوف "قريبًا"). لتشغيله: PAYMENTS_GULF_ONLINE=true و MOYASAR_SECRET_KEY في .env.</div>@endif
@if($review->isNotEmpty())
<div class="card">
  <h2>تحويلات المحفظة اللي مستنية مراجعة</h2>
  <p class="muted small" style="margin-top:-6px">قارن الإيصال باللي وصل على محفظة {{ config('wazafna.payments.wallet_number') }} قبل ما توافق.</p>
  @foreach($review as $p)
    <div style="border-top:1px solid var(--line);padding:12px 0;display:grid;grid-template-columns:160px 1fr;gap:14px;align-items:start">
      <a href="{{ route('admin.billing.receipt', $p) }}" target="_blank" rel="noopener"><img src="{{ route('admin.billing.receipt', $p) }}" alt="إيصال تحويل {{ $p->company?->name }}" style="width:160px;max-height:220px;object-fit:contain;border:1px solid var(--line);border-radius:8px;background:#f8fafc"></a>
      <div>
        <b><a href="{{ route('admin.companies.edit', $p->company_id) }}">{{ $p->company?->name }}</a></b> · باقة {{ $p->plan?->name }} · <b>{{ $p->amountLabel() }}</b>
        <div class="small muted">من محفظة <span dir="ltr">{{ $p->payer }}</span> · {{ $p->created_at->diffForHumans() }} · {{ $p->user?->email }}</div>
        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
          <form method="post" action="{{ route('admin.billing.review', $p) }}" data-confirm="هتفعّل باقة {{ $p->plan?->name }} لـ {{ $p->company?->name }}؟ اتأكدت إن {{ $p->amountLabel() }} وصلوا؟">@csrf<input type="hidden" name="decision" value="approve"><button class="btn">وصل، فعّل الباقة</button></form>
          <form method="post" action="{{ route('admin.billing.review', $p) }}" style="display:flex;gap:6px">@csrf<input type="hidden" name="decision" value="reject">
            <input type="text" name="note" placeholder="سبب الرفض (بيظهر للشركة)" aria-label="سبب الرفض" style="min-width:220px"><button class="btn danger">رفض</button></form>
        </div>
      </div>
    </div>
  @endforeach
</div>
@endif
<div class="card">
  <h2>الاشتراكات المدفوعة الشغالة</h2>
  <div class="tbl"><table>
    <tr><th>الشركة</th><th>الباقة</th><th>الوظائف</th><th>تنتهي</th></tr>
    @forelse($active as $s)
      <tr><td><a href="{{ route('admin.companies.edit', $s->company_id) }}">{{ $s->company?->name }}</a></td><td>{{ $s->plan->name }}</td>
        <td>{{ $s->jobs_used }} / {{ $s->plan->job_limit }}</td><td class="small">{{ $s->ends_at->format('Y-m-d') }} ({{ $s->ends_at->diffForHumans() }})</td></tr>
    @empty <tr><td colspan="4" class="muted">لسه مفيش اشتراكات مدفوعة.</td></tr>
    @endforelse
  </table></div>
</div>
<h2 style="font-size:16px">المدفوعات</h2>
<form class="filters" method="get">
  <select name="status" onchange="this.form.submit()" aria-label="الحالة"><option value="">كل الحالات</option>@foreach(\App\Models\Payment::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
</form>
<div class="tbl"><table>
  <tr><th>#</th><th>الشركة</th><th>الباقة</th><th>المبلغ</th><th>الحالة</th><th>التاريخ</th><th></th></tr>
  @forelse($payments as $p)
    <tr>
      <td class="muted small">{{ $p->id }}</td>
      <td><a href="{{ route('admin.companies.edit', $p->company_id) }}">{{ $p->company?->name }}</a></td>
      <td>{{ $p->plan?->name }}</td><td>{{ $p->amountLabel() }}</td>
      <td><span class="badge {{ ['paid' => 'good', 'initiated' => 'warn', 'review' => 'warn'][$p->status] ?? 'bad' }}">{{ \App\Models\Payment::STATUSES[$p->status] ?? $p->status }}</span></td>
      <td class="small muted">{{ $p->created_at->format('Y-m-d H:i') }}</td>
      <td>@if($p->status === 'initiated' && $p->provider_id)<form method="post" action="{{ route('admin.billing.refresh', $p) }}">@csrf<button class="btn ghost sm">اسأل Moyasar</button></form>@endif</td>
    </tr>
  @empty <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">لسه مفيش مدفوعات.</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $payments])
@endsection
