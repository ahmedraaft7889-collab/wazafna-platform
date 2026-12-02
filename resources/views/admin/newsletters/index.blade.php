@extends('admin.layout', ['title' => 'النشرة البريدية'])
@section('content')
<p style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><a class="btn" href="{{ route('admin.newsletters.create') }}">+ نشرة جديدة</a>
  <span class="muted">{{ number_format($audience) }} مشترك في النشرة.</span></p>
<div class="card" style="margin-bottom:16px;display:flex;gap:18px;flex-wrap:wrap;align-items:center">
  <span><b>حصة الإرسال الساعة دي:</b> {{ number_format($mailUsed) }} / {{ number_format($mailLimit) }} إيميل</span>
  <span class="badge {{ $mailLeft > 0 ? 'good' : 'warn' }}">المتبقي: {{ number_format($mailLeft) }}</span>
  @if($sendingCount)<span class="badge warn">نشرات قيد الإرسال: {{ $sendingCount }}</span>@endif
</div>
<div class="tbl"><table>
  <tr><th>العنوان</th><th>الجمهور</th><th>الحالة</th><th>اتبعتت لـ</th><th>التاريخ</th></tr>
  @forelse($items as $n)
    <tr>
      <td><a href="{{ route('admin.newsletters.edit', $n) }}"><b>{{ $n->subject }}</b></a></td>
      <td>{{ $n->country?->name ?? 'الكل' }}</td>
      <td><span class="badge {{ ['sent' => 'good', 'sending' => 'warn'][$n->status] ?? '' }}">{{ \App\Models\Newsletter::STATUSES[$n->status] }}</span></td>
      <td>{{ number_format($n->sent_count) }}</td>
      <td class="small muted">{{ ($n->finished_at ?? $n->started_at ?? $n->created_at)->format('Y-m-d') }}</td>
    </tr>
  @empty <tr><td colspan="5" class="muted">لسه مفيش نشرات.</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $items])
@endsection
