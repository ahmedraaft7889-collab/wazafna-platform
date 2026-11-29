@extends('admin.layout', ['title' => 'التحويلات 301 ('.number_format($total).')'])
@section('content')
<form class="card" method="post" action="{{ route('admin.redirects.store') }}">
  @csrf
  <h2>تحويل جديد</h2>
  <div class="row" style="grid-template-columns:2fr 2fr 1fr auto;align-items:end">
    @include('admin.partials.input', ['name' => 'from_path', 'label' => 'من (الرابط القديم)', 'value' => '', 'ltr' => true, 'required' => true, 'placeholder' => '/old-page'])
    @include('admin.partials.input', ['name' => 'to_path', 'label' => 'إلى', 'value' => '', 'ltr' => true, 'required' => true, 'placeholder' => '/jobs/riyadh'])
    @include('admin.partials.input', ['name' => 'code', 'label' => 'النوع', 'type' => 'select', 'options' => ['301' => '301 دائم', '302' => '302 مؤقت'], 'value' => '301'])
    <div class="field"><button class="btn">ضيف</button></div>
  </div>
</form>
@include('admin.partials.search', ['placeholder' => 'دوّر في الروابط'])
<div class="tbl"><table>
  <tr><th>من</th><th>إلى</th><th>النوع</th><th>الزيارات</th><th>آخر زيارة</th><th></th></tr>
  @forelse($redirects as $r)
    <tr>
      <td dir="ltr" class="small" style="text-align:left;word-break:break-all">/{{ $r->from_path }}</td>
      <td dir="ltr" class="small" style="text-align:left;word-break:break-all">{{ $r->to_path }}</td>
      <td>{{ $r->code }}</td><td>{{ number_format($r->hits) }}</td>
      <td class="muted small">{{ $r->last_hit_at?->diffForHumans() }}</td>
      <td><form method="post" action="{{ route('admin.redirects.destroy', $r) }}" data-confirm="هتمسح التحويل ده؟ الرابط القديم هيطلع 404.">@csrf @method('delete')<button class="btn danger sm">امسح</button></form></td>
    </tr>
  @empty
    <tr><td colspan="6" class="muted" style="padding:24px;text-align:center">مفيش تحويلات. بتتعمل تلقائي لما تنقل الموقع القديم أو تغيّر رابط.</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $redirects])
@endsection
