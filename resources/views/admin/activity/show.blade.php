@extends('admin.layout', ['title' => 'زيارة '.$visit->user_name])
@php $t = fn ($d) => $d?->copy()->timezone('Asia/Riyadh'); @endphp
@section('actions')<a class="btn ghost sm" href="{{ route('admin.activity.index') }}">كل الزيارات</a>@endsection
@section('content')
<div data-live>
<div class="stats">
  <div class="stat"><b style="font-size:18px">{{ $t($visit->started_at)->format('g:i a') }}</b>دخل يوم {{ $t($visit->started_at)->format('Y-m-d') }}</div>
  <div class="stat"><b style="font-size:18px">@if($visit->isLive())● لسه فاتح @else {{ $t($visit->endedAt())->format('g:i a') }} @endif</b>{{ $visit->isLive() ? 'آخر نشاط '.$t($visit->last_seen_at)->format('g:i:s a') : ($visit->end_reason === 'logout' ? 'سجّل خروج' : 'قفل من غير خروج') }}</div>
  <div class="stat"><b style="font-size:18px">{{ $visit->duration() }}</b>مدة القعدة</div>
  <div class="stat"><b>{{ $actions->count() }}</b>حركة</div>
</div>
<p class="muted small">{{ $visit->user_name }} (<span dir="ltr">{{ $visit->user_email }}</span>) · {{ $visit->device() }} · IP <span dir="ltr">{{ $visit->ip }}</span></p>

<div class="tbl"><table>
  <tr><th>الوقت</th><th>بعد</th><th>عمل إيه</th><th>على إيه</th><th>الرابط</th></tr>
  @php $prev = $visit->started_at; @endphp
  @foreach($actions as $a)
    <tr>
      <td class="small" style="white-space:nowrap">{{ $t($a->created_at)->format('g:i:s a') }}</td>
      <td class="small muted" style="white-space:nowrap">{{ $loop->first ? '' : \Carbon\CarbonInterval::seconds($prev->diffInSeconds($a->created_at))->cascade()->forHumans(['short' => true]) }}</td>
      <td>{{ $a->label }}@if($a->status >= 400) <span class="badge bad">فشلت ({{ $a->status }})</span>@endif</td>
      <td class="small">{{ $a->subject }}</td>
      <td class="small muted" dir="ltr" style="text-align:left;word-break:break-all">{{ $a->method }} /{{ $a->path }}</td>
    </tr>
    @php $prev = $a->created_at; @endphp
  @endforeach
</table></div>
</div>
@endsection
