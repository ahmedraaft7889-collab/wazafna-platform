@extends('admin.layout', ['title' => 'المشتركين'])
@section('content')
<div class="stats">
  <div class="stat" style="border-color:var(--blue,#105DC7)"><b>{{ number_format($stats['active']) }}</b>المشتركين دلوقتي <span class="small muted">(مأكدين ومش لاغيين)</span></div>
  <div class="stat"><b>{{ number_format($stats['total']) }}</b>إجمالي المسجلين</div>
  <div class="stat"><b>{{ number_format($stats['alerts']) }}</b>في تنبيهات الوظايف</div>
  <div class="stat"><b>{{ number_format($stats['newsletter']) }}</b>في النشرة البريدية</div>
  <div class="stat"><b>{{ number_format($stats['week']) }}</b>جديد الأسبوع ده</div>
  <div class="stat"><b>{{ number_format($stats['pending']) }}</b>لسه ماأكدوش</div>
  <div class="stat"><b>{{ number_format($stats['spam']) }}</b>محاولة سبام اتمنعت النهارده</div>
</div>
@if($stats['stale'])
<div class="flash bad" style="justify-content:space-between;flex-wrap:wrap;font-weight:400;margin-bottom:16px">
  <span><b>{{ number_format($stats['stale']) }}</b> مشترك مستنيين تأكيد من أكتر من 7 أيام. غالبًا مش هيأكدوا، ووجودهم بيضر سمعة الإرسال في Brevo.</span>
  <form method="post" action="{{ route('admin.subscribers.purge-stale') }}" data-confirm="هتمسح {{ $stats['stale'] }} مشترك ماأكدوش من أكتر من 7 أيام نهائيًا؟">@csrf<button class="btn danger sm">امسحهم كلهم</button></form>
</div>
@endif
@if($stats['pending'])
<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px">
  <form method="post" action="{{ route('admin.subscribers.resend-all') }}" data-confirm="هنعيد إرسال إيميل التفعيل لكل اللي مستنيين تأكيد وآخر إيميل ليهم من أكتر من 24 ساعة. نكمل؟">@csrf<button class="btn ghost sm" @disabled(! $stats['resendable'])>إعادة إرسال التأكيد للكل ({{ number_format($stats['resendable']) }})</button></form>
  <span class="small muted">مرة واحدة كل 24 ساعة لكل إيميل، وفي حدود {{ number_format($stats['budget']) }} إيميل فاضلين الساعة دي.</span>
</div>
@endif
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
      <td style="white-space:nowrap">
        @if(! $s->confirmed_at)
          @if($s->canResendConfirmation())
            <form method="post" action="{{ route('admin.subscribers.resend', $s) }}" style="display:inline">@csrf<button class="btn ghost sm">إعادة إرسال تأكيد</button></form>
          @else
            <button class="btn ghost sm" disabled title="متاح {{ $s->nextConfirmationAt()?->diffForHumans() }}">اتبعت ({{ $s->nextConfirmationAt()?->diffForHumans(null, true) }})</button>
          @endif
        @endif
        <form method="post" action="{{ route('admin.subscribers.destroy', $s) }}" data-confirm="هتمسح {{ $s->email }} نهائيًا؟" style="display:inline">@csrf @method('delete')<button class="btn danger sm">امسح</button></form>
      </td>
    </tr>
  @empty <tr><td colspan="6" class="muted">لسه مفيش مشتركين. صندوق «ابعتلي الوظايف» ظاهر في صفحات الوظايف والرئيسية.</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $subs])
@endsection
