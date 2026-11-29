@extends('admin.layout', ['title' => 'باقات الشركات'])
@section('content')
<div class="tbl"><table>
  <tr><th>الباقة</th><th>الخليج</th><th>مصر</th><th>الوظائف</th><th>مدة الوظيفة</th><th>مميزة</th><th>مشتركين</th><th>الحالة</th><th></th></tr>
  @foreach($plans as $p)
    <tr>
      <td><b>{{ $p->name }}</b></td>
      <td>{{ $p->price ? number_format($p->price).' ريال / '.($p->period === 'year' ? 'سنة' : 'شهر') : 'مجانًا' }}</td>
      <td>{{ $p->price_egp ? number_format($p->price_egp).' جنيه' : 'مجانًا' }}</td>
      <td>{{ $p->job_limit }}</td><td>{{ $p->job_duration_days }} يوم</td><td>{{ $p->featured_limit }}</td>
      <td>{{ $p->subscriptions_count }}</td>
      <td>@if($p->active)<span class="badge good">ظاهرة</span>@else<span class="badge">مخفية</span>@endif</td>
      <td><a class="btn ghost sm" href="{{ route('admin.plans.edit', $p) }}">عدّل</a></td>
    </tr>
  @endforeach
</table></div>
<p class="muted small">تعديل السعر بيسري على الاشتراكات الجديدة بس، اللي مشترك فعلًا بيكمّل بسعره لحد ما الاشتراك يخلص.</p>
@endsection
