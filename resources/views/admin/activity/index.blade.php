@extends('admin.layout', ['title' => 'سجل النشاط'])
@php $t = fn ($d) => $d?->copy()->timezone('Asia/Riyadh'); @endphp
@section('content')
<div data-live>
<p class="muted small" style="margin-top:0">كل دخول للوحة التحكم وكل حركة فيها بتتسجل لحظة ما تحصل، والسجل ده مابيتمسحش ولا بيتعدل من اللوحة. الصفحة بتتحدث لوحدها كل 15 ثانية.</p>

<div class="stats">
  <div class="stat"><b>{{ $live->count() }}</b>فاتحين اللوحة دلوقتي</div>
  <div class="stat"><b>{{ $today->count() }}</b>زيارة النهارده</div>
  <div class="stat"><b>{{ $today->sum('actions_count') }}</b>حركة النهارده</div>
  <div class="stat"><b style="font-size:18px">{{ \App\Models\AdminVisit::human($today->sum(fn ($v) => $v->seconds())) }}</b>وقت القعدة النهارده</div>
</div>

@if($live->isNotEmpty())
<div class="card">
  <h2>فاتحين اللوحة دلوقتي</h2>
  @foreach($live as $v)
    <div style="display:flex;gap:10px;align-items:center;padding:6px 0;border-bottom:1px solid var(--line)">
      <span class="badge good">● متصل</span>
      <b>{{ $v->user_name }}</b>
      <span class="muted small">من {{ $t($v->started_at)->format('g:i a') }} ({{ $v->duration() }}) · {{ $v->device() }} · <span dir="ltr">{{ $v->ip }}</span></span>
      <a class="small" href="{{ route('admin.activity.show', $v) }}" style="margin-inline-start:auto">الحركات ({{ $v->actions_count }})</a>
    </div>
  @endforeach
</div>
@endif

<div class="card">
  <h2>آخر الحركات</h2>
  <div class="tbl"><table>
    <tr><th>الوقت</th><th>مين</th><th>عمل إيه</th><th>على إيه</th></tr>
    @forelse($recent as $a)
      <tr>
        <td class="small" style="white-space:nowrap">{{ $t($a->created_at)->format('g:i:s a') }}<br><span class="muted">{{ $t($a->created_at)->format('Y-m-d') }}</span></td>
        <td>{{ $a->user_name }}</td>
        <td>{{ $a->label }}@if($a->status >= 400) <span class="badge bad">فشلت</span>@endif</td>
        <td class="small">{{ $a->subject }}</td>
      </tr>
    @empty
      <tr><td colspan="4" class="muted" style="padding:20px;text-align:center">لسه مفيش حركات.</td></tr>
    @endforelse
  </table></div>
</div>
</div>

<div class="card">
  <h2>الزيارات</h2>
  <form class="filters" method="get">
    <select name="user" aria-label="العضو"><option value="">كل الفريق</option>@foreach($team as $u)<option value="{{ $u->id }}" @selected($filter['user'] === $u->id)>{{ $u->name }}</option>@endforeach</select>
    <input type="date" name="day" value="{{ $filter['day'] }}" aria-label="اليوم">
    <button class="btn">اعرض</button>
    @if($filter['user'] || $filter['day'])<a class="btn ghost" href="{{ route('admin.activity.index') }}">الكل</a>@endif
  </form>
  <div class="tbl"><table>
    <tr><th>مين</th><th>دخل</th><th>خرج</th><th>قعد</th><th>الحركات</th><th>الجهاز</th><th>IP</th><th></th></tr>
    @forelse($visits as $v)
      <tr>
        <td><b>{{ $v->user_name }}</b><br><span class="muted small" dir="ltr">{{ $v->user_email }}</span></td>
        <td class="small" style="white-space:nowrap">{{ $t($v->started_at)->format('Y-m-d g:i a') }}@if($v->started_by !== 'login')<br><span class="muted">{{ $v->started_by === 'remember' ? 'دخول محفوظ' : 'رجع بعد سكون' }}</span>@endif</td>
        <td class="small" style="white-space:nowrap">
          @if($v->isLive())<span class="badge good">● لسه فاتح</span>
          @else {{ $t($v->endedAt())->format('g:i a') }}<br><span class="muted">{{ $v->end_reason === 'logout' ? 'سجّل خروج' : 'قفل من غير خروج' }}</span>@endif
        </td>
        <td>{{ $v->duration() }}</td>
        <td>{{ number_format($v->actions_count) }}</td>
        <td class="small">{{ $v->device() }}</td>
        <td class="small" dir="ltr" style="text-align:left">{{ $v->ip }}</td>
        <td><a class="btn ghost sm" href="{{ route('admin.activity.show', $v) }}">التفاصيل</a></td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted" style="padding:20px;text-align:center">مفيش زيارات بالفلتر ده.</td></tr>
    @endforelse
  </table></div>
  @include('admin.partials.pager', ['items' => $visits])
</div>

<div class="card">
  <h2>محاولات دخول فاشلة</h2>
  <div class="tbl"><table>
    <tr><th>الوقت</th><th>الإيميل اللي اتكتب</th><th>السبب</th><th>IP</th></tr>
    @forelse($failed as $a)
      <tr><td class="small">{{ $t($a->created_at)->format('Y-m-d g:i a') }}</td><td dir="ltr" style="text-align:left">{{ $a->subject }}</td><td class="small">{{ $a->label }}</td><td class="small" dir="ltr" style="text-align:left">{{ $a->ip }}</td></tr>
    @empty
      <tr><td colspan="4" class="muted" style="padding:20px;text-align:center">مفيش محاولات فاشلة.</td></tr>
    @endforelse
  </table></div>
</div>
@endsection
