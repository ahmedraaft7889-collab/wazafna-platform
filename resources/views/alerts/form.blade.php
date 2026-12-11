@extends('layouts.app', ['title' => $manage ? 'إعدادات التنبيهات' : 'تنبيهات الوظائف بالإيميل', 'description' => 'اشترك مجانًا ويوصلك إيميل بالوظايف الجديدة في مجالك ومدينتك أول ما تنزل على وظفنا.', 'noindex' => $manage || request()->query(), 'canonical' => $manage ? null : route('alerts.create')])
@section('content')
<div class="layout">
<div>
<h1>{{ $manage ? 'إعدادات التنبيهات' : 'خلّي الوظايف توصلك' }}</h1>
<p class="muted">{{ $manage ? $s->email : 'اختار مجالك ومدينتك، وهنبعتلك الوظايف الجديدة أول ما تنزل. مجانًا، وتقدر تلغي في أي وقت.' }}</p>
@if(session('ok'))<div class="card" role="status" style="border-color:#bbf7d0;color:var(--green);margin-bottom:14px">{{ session('ok') }}</div>@endif
@if(session('alert_ok'))<div class="card" role="status" style="border-color:#bbf7d0;color:var(--green);margin-bottom:14px">{{ session('alert_ok') }}</div>@endif
@if(session('alert_bad'))<div class="card" role="alert" style="border-color:#fecaca;color:#b91c1c;margin-bottom:14px">{{ session('alert_bad') }}</div>@endif
<form class="card form" id="alert-box" method="post" action="{{ $manage ? route('alerts.update', $s->token) : route('alerts.store') }}">
  @csrf @if($manage) @method('put') @endif
  @unless($manage)
    <label for="a-email">الإيميل</label>
    <input id="a-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr">
    @error('email')<div class="err">{{ $message }}</div>@enderror
    @include('partials.human-check')
  @endunless
  <label for="a-cat">المجال</label>
  <select id="a-cat" name="category_id"><option value="">كل المجالات</option>
    @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $s->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>
  <label for="a-country">الدولة</label>
  <select id="a-country" name="country_id"><option value="">كل الدول</option>
    @foreach($countries as $c)<option value="{{ $c->id }}" data-name="{{ $c->name }}" @selected(old('country_id', $s->country_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>
  <label for="a-loc">المدينة</label>
  <select id="a-loc" name="location_id"><option value="">كل المدن</option>
    @foreach($locations as $country => $ls)<optgroup label="{{ $country }}" data-country="{{ $country }}">@foreach($ls as $l)<option value="{{ $l->id }}" @selected(old('location_id', $s->location_id) == $l->id)>{{ $l->name }}</option>@endforeach</optgroup>@endforeach</select>
  <label for="a-freq">ابعتلي</label>
  <select id="a-freq" name="frequency">@foreach(\App\Models\Subscriber::FREQUENCIES as $k => $v)<option value="{{ $k }}" @selected(old('frequency', $s->frequency) === $k)>{{ $v }}</option>@endforeach</select>
  <input type="hidden" name="alerts" value="0"><input type="hidden" name="newsletter" value="0">
  @if($manage)<label class="chk"><input type="checkbox" name="alerts" value="1" @checked($s->alerts)> تنبيهات الوظايف</label>@else<input type="hidden" name="alerts" value="1">@endif
  <label class="chk"><input type="checkbox" name="newsletter" value="1" @checked(old('newsletter', $s->newsletter))> النشرة البريدية (نصايح التوظيف والسيرة الذاتية، مرة كل فترة)</label>
  <button class="btn" style="margin-top:14px">{{ $manage ? 'احفظ' : 'اشترك' }}</button>
</form>
@if($manage)<p class="small"><a href="{{ route('alerts.unsubscribe', $s->token) }}" style="color:var(--muted)">إلغاء الاشتراك من كل حاجة</a></p>@endif
</div>
<aside class="side">
  <div class="card">
    <h2 style="margin-top:0;font-size:18px">ليه تشترك في التنبيهات؟</h2>
    <ul class="muted" style="padding-inline-start:18px;margin:0;line-height:1.9">
      <li><b>توصلك الوظيفة بدري:</b> أول ما تنزل، قبل ما يقدّم عليها مئات.</li>
      <li><b>على قد اختيارك:</b> مجالك ودولتك ومدينتك بس، من غير زحمة.</li>
      <li><b>إنت اللي بتحدد:</b> ملخص كل يوم أو كل أسبوع، ومفيش إيميل لو مفيش جديد.</li>
      <li><b>مجانًا ومن غير حساب:</b> وتلغي بضغطة من آخر أي إيميل.</li>
    </ul>
  </div>
</aside>
</div>
@unless($manage)
<section class="card" style="margin-top:20px">
  <h2 style="margin-top:0">إزاي تنبيهات وظفنا بتشتغل؟</h2>
  <ol style="padding-inline-start:20px;line-height:1.9;margin:0">
    <li>اكتب إيميلك واختار التخصص والمدينة اللي بتدوّر فيهم، أو سيبهم فاضيين عشان يوصلك كل جديد.</li>
    <li>هيوصلك إيميل تأكيد، اضغط على الرابط اللي فيه عشان التنبيه يبدأ يشتغل.</li>
    <li>أول ما تنزل وظيفة مناسبة في السعودية أو الإمارات أو الكويت أو قطر أو البحرين أو عُمان أو مصر، هنبعتهالك بالمسمى والشركة والراتب ورابط التقديم.</li>
  </ol>
  <h2>أسئلة شائعة</h2>
  <h3 style="font-size:16px;margin-bottom:4px">هل التنبيهات مجانية؟</h3>
  <p class="muted" style="margin-top:0">أيوه، مجانية تمامًا ومن غير ما تعمل حساب على الموقع.</p>
  <h3 style="font-size:16px;margin-bottom:4px">كام إيميل هيوصلني؟</h3>
  <p class="muted" style="margin-top:0">إنت اللي بتختار: كل يوم ملخص واحد، أو كل أسبوع. ومش هنبعت حاجة لو مفيش وظايف جديدة في اختيارك.</p>
  <h3 style="font-size:16px;margin-bottom:4px">أقدر ألغي التنبيه؟</h3>
  <p class="muted" style="margin-top:0">في أي وقت بضغطة واحدة من رابط «إلغاء الاشتراك» اللي في آخر كل إيميل، أو تغيّر التخصص والمدينة من رابط الإعدادات.</p>
  <p style="margin-bottom:0">وعلى ما يوصلك أول تنبيه، تقدر <a href="{{ route('jobs.index') }}">تتصفح أحدث الوظائف</a> أو <a href="{{ route('tools.cv') }}">تجهّز سيرتك الذاتية</a> عشان تبقى جاهز تقدّم.</p>
</section>
@endunless
@push('bottom')
<script>
(function(){
  // المدن بتتفلتر على الدولة المختارة (كل المدن لو «كل الدول»)
  var c=document.getElementById('a-country'),l=document.getElementById('a-loc');if(!c||!l)return;
  function f(){
    var o=c.options[c.selectedIndex],n=o&&o.value?o.getAttribute('data-name'):'';
    l.querySelectorAll('optgroup').forEach(function(g){var on=!n||g.getAttribute('data-country')===n;g.hidden=!on;g.disabled=!on;});
    var s=l.options[l.selectedIndex];if(s&&s.parentNode.disabled)l.value='';
  }
  c.addEventListener('change',f);f();
})();
</script>
@endpush
@endsection
