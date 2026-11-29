@extends('admin.layout', ['title' => $n->exists ? 'النشرة: '.$n->subject : 'نشرة جديدة'])
@section('content')
@php($locked = $n->exists && $n->status !== 'draft')
<div class="edit-grid">
  <form class="card" method="post" action="{{ $n->exists ? route('admin.newsletters.update', $n) : route('admin.newsletters.store') }}" id="nl">
    @csrf @if($n->exists) @method('put') @endif
    @include('admin.partials.input', ['name' => 'subject', 'label' => 'العنوان (Subject)', 'value' => $n->subject, 'required' => true, 'hint' => 'قصير وواضح، زي: «10 وظايف محاسبة في الرياض الأسبوع ده»'])
    @include('admin.partials.input', ['name' => 'body', 'label' => 'الرسالة', 'type' => 'textarea', 'rows' => 14, 'value' => $n->body,
      'hint' => 'سطر فاضي = فقرة جديدة. **كلام** = تخين، - في أول السطر = نقطة، [النص](الرابط) = لينك.'])
    @include('admin.partials.input', ['name' => 'country_id', 'label' => 'تتبعت لمين', 'type' => 'select', 'empty' => 'كل المشتركين', 'options' => $countries, 'value' => $n->country_id])
    <label class="check"><input type="hidden" name="include_jobs" value="0"><input type="checkbox" name="include_jobs" value="1" @checked(old('include_jobs', $n->include_jobs))> ضيف آخر 8 وظايف تحت الرسالة</label>
    @unless($locked)<button class="btn" style="margin-top:14px">احفظ</button>@endunless
  </form>
  <div class="sticky">
    @if($n->exists)
      <div class="card">
        <h2>الإرسال</h2>
        <p>الحالة: <span class="badge {{ ['sent' => 'good', 'sending' => 'warn'][$n->status] ?? '' }}">{{ \App\Models\Newsletter::STATUSES[$n->status] }}</span></p>
        @if($n->status === 'draft')
          <p class="small muted">هتوصل لـ <b>{{ number_format($count) }}</b> مشترك.</p>
          <form method="post" action="{{ route('admin.newsletters.test', $n) }}">@csrf<button class="btn ghost" style="width:100%">ابعت تجربة لإيميلي</button></form>
          <form method="post" action="{{ route('admin.newsletters.send', $n) }}" data-confirm="هتبعت «{{ $n->subject }}» لـ {{ number_format($count) }} مشترك. الإرسال مايتلغيش بعد ما يوصل. متأكد؟" style="margin-top:8px">@csrf<button class="btn" style="width:100%" @disabled(!$count)>ابعت للمشتركين</button></form>
          <form method="post" action="{{ route('admin.newsletters.destroy', $n) }}" data-confirm="هتمسح المسودة دي؟" style="margin-top:8px">@csrf @method('delete')<button class="btn danger sm">امسح المسودة</button></form>
        @else
          <p>اتبعتت لـ <b>{{ number_format($n->sent_count) }}</b> من {{ number_format($count) }}.</p>
          @if($n->status === 'sending')
            <p class="small muted">الإرسال شغال على دفعات كل 10 دقايق.</p>
            <form method="post" action="{{ route('admin.newsletters.cancel', $n) }}" data-confirm="هتوقف الإرسال؟ اللي ماوصلهمش مش هيوصلهم.">@csrf<button class="btn danger sm">وقّف الإرسال</button></form>
          @endif
        @endif
      </div>
    @else
      <div class="card"><p class="small muted">احفظها الأول كمسودة، وبعدين تقدر تبعت تجربة لنفسك قبل الإرسال.</p></div>
    @endif
  </div>
</div>
@endsection
