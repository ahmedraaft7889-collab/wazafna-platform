@extends('employer.layout', ['title' => 'وظايف '.$company->name])
@section('body')
<div class="grid g2" style="margin-bottom:18px">
  <div class="card">
    <div class="muted small">باقتك</div>
    @if($sub)
      <h2 style="margin:2px 0">{{ $sub->plan->name }}</h2>
      <div>فاضل لك <b>{{ $sub->jobsLeft() }}</b> من {{ $sub->plan->job_limit }} وظيفة@if($sub->plan->featured_limit) و <b>{{ $sub->featuredLeft() }}</b> مميزة@endif</div>
      <div class="meter"><i style="width:{{ $sub->plan->job_limit ? min(100, $sub->jobs_used / $sub->plan->job_limit * 100) : 100 }}%"></i></div>
      <div class="small muted">بتتجدد {{ $sub->ends_at->translatedFormat('j F Y') }}</div>
    @endif
    <p style="margin-bottom:0"><a class="btn" href="{{ route('employer.jobs.create') }}">+ انشر وظيفة</a> <a class="btn ghost" href="{{ route('employer.billing') }}">رقّي الباقة</a></p>
  </div>
  <div class="card">
    <div class="muted small">صفحة شركتك</div>
    <h2 style="margin:2px 0">{{ $company->name }} @if($company->verified)<span class="badge good">موثّقة</span>@else<span class="badge warn">بتتراجع</span>@endif</h2>
    <div><b>{{ number_format($views) }}</b> مشاهدة لوظايفك</div>
    <p style="margin-bottom:0"><a href="{{ $company->url() }}" target="_blank" rel="noopener">افتح صفحة الشركة ↗</a> · <a href="{{ route('employer.company') }}">كمّل بياناتها</a></p>
  </div>
</div>
<div class="tbl"><table>
  <tr><th>الوظيفة</th><th>الحالة</th><th>المشاهدات</th><th>تنتهي</th><th></th></tr>
  @forelse($jobs as $j)
    <tr>
      <td><b>{{ $j->title }}</b><div class="small muted">{{ $j->placeLabel() }}</div></td>
      <td>@if($j->status === 'pending')<span class="badge warn">بتتراجع</span>@elseif($j->isExpired())<span class="badge">منتهية</span>@elseif($j->status === 'published')<span class="badge good">منشورة</span>@else<span class="badge">{{ $j->status }}</span>@endif
        @if($j->featured) <span class="badge warn">مميزة</span>@endif</td>
      <td>{{ number_format($j->views) }}</td>
      <td class="small muted">{{ $j->validThrough()?->format('Y-m-d') }}</td>
      <td style="white-space:nowrap">
        @if($j->status === 'published' && !$j->isExpired())<a href="{{ $j->url() }}" target="_blank" rel="noopener">عرض</a> · @endif
        <a href="{{ route('employer.jobs.edit', $j) }}">تعديل</a>
        @unless($j->isExpired())
        <form method="post" action="{{ route('employer.jobs.close', $j) }}" style="display:inline" data-c="هتقفل وظيفة «{{ $j->title }}»؟ مش هتظهر في الوظايف المتاحة." onsubmit="return confirm(this.dataset.c)">@csrf<button class="btn ghost" style="padding:2px 10px;font-size:13px">اتملت</button></form>
        @endunless
      </td>
    </tr>
  @empty
    <tr><td colspan="5" style="text-align:center;padding:28px">لسه مانزّلتش وظايف. <a href="{{ route('employer.jobs.create') }}">انشر أول وظيفة</a> وهتوصل لآلاف الباحثين في الخليج.</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $jobs])
@endsection
