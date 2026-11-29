@extends('admin.layout', ['title' => 'المدفوعات والاشتراكات'])
@section('content')
<div class="stats">
  <div class="stat"><b>{{ number_format($revenue['month']) }}</b>ريال الشهر ده</div>
  <div class="stat"><b>{{ number_format($revenue['total']) }}</b>ريال من الأول</div>
  <div class="stat"><b>{{ $active->count() }}</b>اشتراك مدفوع شغال</div>
</div>
@if(!config('services.moyasar.secret'))<div class="flash bad">الدفع أونلاين مقفول: حط MOYASAR_SECRET_KEY في ملف .env. لحد ما يتحط تقدر تفعّل الباقات يدوي من صفحة الشركة.</div>@endif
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
      <td><span class="badge {{ ['paid' => 'good', 'initiated' => 'warn'][$p->status] ?? 'bad' }}">{{ \App\Models\Payment::STATUSES[$p->status] ?? $p->status }}</span></td>
      <td class="small muted">{{ $p->created_at->format('Y-m-d H:i') }}</td>
      <td>@if($p->status === 'initiated' && $p->provider_id)<form method="post" action="{{ route('admin.billing.refresh', $p) }}">@csrf<button class="btn ghost sm">اسأل Moyasar</button></form>@endif</td>
    </tr>
  @empty <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">لسه مفيش مدفوعات.</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $payments])
@endsection
