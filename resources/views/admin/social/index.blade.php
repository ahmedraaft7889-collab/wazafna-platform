@extends('admin.layout', ['title' => 'النشر على السوشيال'])
@section('content')
<p><a class="btn" href="{{ route('admin.social.studio') }}">اعمل بوست لوظيفة (صورة + نص)</a></p>
@if(auth()->user()->isAdmin())<p><a class="btn" href="{{ route('admin.social.settings') }}">مفاتيح الشبكات</a></p>@endif
<p class="muted">كل وظيفة جديدة بتتنشر لوحدها خلال 5 دقايق على الشبكات المتفعّلة. الوظايف المنقولة من الموقع القديم مش بتتنشر تاني.</p>
<div class="stats">
  @foreach($networks as $key => $n)
    <div class="stat"><b style="font-size:18px">{{ \App\Models\SocialPost::NETWORKS[$key] }}</b>
      @if($n['enabled'])<span class="badge good">متفعّل</span> <span class="small">{{ $n['sent'] }} النهارده</span>@if($n['failed']) · <span class="badge bad">{{ $n['failed'] }} فشل</span>@endif
      @else<span class="badge">محتاج مفاتيح</span>@endif</div>
  @endforeach
</div>

<div class="card">
  <h2>قناة الواتساب ({{ $whatsapp->count() }} مستنية)</h2>
  <p class="muted small" style="margin-top:-6px">واتساب مالوش طريقة رسمية للنشر الأوتوماتيك في القنوات. دوس "انسخ وافتح القناة"، الصق في القناة، وبعدين "اتنشرت".</p>
  @if(!$whatsappUrl)<div class="flash bad">حط رابط القناة من «مفاتيح الشبكات» عشان الزرار يفتحها على طول.</div>@endif
  @forelse($whatsapp as $w)
    <div style="border-top:1px solid var(--line);padding:10px 0;display:grid;grid-template-columns:1fr auto;gap:10px;align-items:start">
      <pre style="white-space:pre-wrap;font:inherit;margin:0;font-size:14px" id="wa{{ $w['post']->id }}">{{ $w['text'] }}</pre>
      <div style="display:flex;flex-direction:column;gap:6px">
        <button type="button" class="btn sm" data-copy="wa{{ $w['post']->id }}" data-open="{{ $whatsappUrl }}">انسخ وافتح القناة</button>
        <form method="post" action="{{ route('admin.social.whatsapp', [$w['post'], 'done']) }}">@csrf<button class="btn ghost sm" style="width:100%">اتنشرت ✓</button></form>
        <form method="post" action="{{ route('admin.social.whatsapp', [$w['post'], 'skip']) }}">@csrf<button class="btn danger sm" style="width:100%">تخطّي</button></form>
      </div>
    </div>
  @empty <p class="muted">مفيش وظايف مستنية.</p>
  @endforelse
</div>

<div class="card">
  <h2>آخر البوستات</h2>
  <div class="tbl"><table>
    <tr><th>الوظيفة</th><th>الشبكة</th><th>الحالة</th><th>الوقت</th><th></th></tr>
    @forelse($recent as $p)
      <tr>
        <td>{{ \Illuminate\Support\Str::limit($p->job?->title, 60) }}</td>
        <td>{{ \App\Models\SocialPost::NETWORKS[$p->network] ?? $p->network }}</td>
        <td><span class="badge {{ ['sent' => 'good', 'failed' => 'bad'][$p->status] ?? '' }}">{{ ['sent' => 'اتنشر', 'failed' => 'فشل', 'skipped' => 'اتخطى'][$p->status] ?? $p->status }}</span>
          @if($p->error)<div class="small muted" dir="auto">{{ \Illuminate\Support\Str::limit($p->error, 140) }}</div>@endif</td>
        <td class="small muted">{{ $p->updated_at->diffForHumans() }}</td>
        <td>@if($p->status === 'failed')<form method="post" action="{{ route('admin.social.retry', $p) }}">@csrf<button class="btn ghost sm">جرّب تاني</button></form>@endif</td>
      </tr>
    @empty <tr><td colspan="5" class="muted">لسه مفيش بوستات.</td></tr>
    @endforelse
  </table></div>
</div>
@push('scripts')
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]'); if (!b) return;
  var t = document.getElementById(b.dataset.copy).textContent;
  (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { b.textContent = 'اتنسخ ✓'; }, function () { b.textContent = 'انسخ يدوي'; });
  if (b.dataset.open) window.open(b.dataset.open, '_blank', 'noopener');
});
</script>
@endpush
@endsection
