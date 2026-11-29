@extends('admin.layout', ['title' => 'المشتركين'])
@section('content')
<div class="stats">
  <div class="stat"><b>{{ number_format($stats['active']) }}</b>مشترك مأكد</div>
  <div class="stat"><b>{{ number_format($stats['alerts']) }}</b>في تنبيهات الوظايف</div>
  <div class="stat"><b>{{ number_format($stats['newsletter']) }}</b>في النشرة البريدية</div>
  <div class="stat"><b>{{ number_format($stats['week']) }}</b>جديد الأسبوع ده</div>
  <div class="stat"><b>{{ number_format($stats['pending']) }}</b>لسه ماأكدوش</div>
</div>
@if($topCategories->isNotEmpty() || $topPlaces->isNotEmpty())
<div class="row" style="margin-bottom:16px">
  <div class="card"><h2>أكتر المجالات المطلوبة</h2>@foreach($topCategories as $r)<div class="small">{{ $r->category?->name }} <b>{{ $r->n }}</b></div>@endforeach</div>
  <div class="card"><h2>أكتر المدن المطلوبة</h2>@foreach($topPlaces as $r)<div class="small">{{ $r->location?->name }} <b>{{ $r->n }}</b></div>@endforeach</div>
</div>
@endif
@include('admin.partials.search', ['q' => $q, 'placeholder' => 'دوّر بالإيميل', 'statuses' => ['active' => 'مأكد', 'pending' => 'لسه ماأكدش', 'unsubscribed' => 'لغى']])
<div class="tbl"><table>
  <tr><th>الإيميل</th><th>عايز</th><th>بيوصله</th><th>الحالة</th><th>اشترك</th><th></th></tr>
  @forelse($subs as $s)
    <tr>
      <td dir="ltr" style="text-align:left">{{ $s->email }}</td>
      <td>{{ $s->label() }}</td>
      <td class="small">@if($s->alerts)تنبيهات {{ \App\Models\Subscriber::FREQUENCIES[$s->frequency] ?? '' }}@endif @if($s->newsletter)<span class="badge">نشرة</span>@endif</td>
      <td>@if($s->unsubscribed_at)<span class="badge">لغى</span>@elseif($s->confirmed_at)<span class="badge good">مأكد</span>@else<span class="badge warn">مستني تأكيد</span>@endif</td>
      <td class="small muted">{{ $s->created_at->diffForHumans() }}</td>
      <td><form method="post" action="{{ route('admin.subscribers.destroy', $s) }}" data-confirm="هتمسح {{ $s->email }} نهائيًا؟">@csrf @method('delete')<button class="btn danger sm">امسح</button></form></td>
    </tr>
  @empty <tr><td colspan="6" class="muted">لسه مفيش مشتركين. صندوق «ابعتلي الوظايف» ظاهر في صفحات الوظايف والرئيسية.</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $subs])
@endsection
