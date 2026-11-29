@extends('layouts.app', ['title' => $manage ? 'إعدادات التنبيهات' : 'تنبيهات الوظائف بالإيميل', 'description' => 'اشترك مجانًا ويوصلك إيميل بالوظايف الجديدة في مجالك ومدينتك أول ما تنزل على وظفنا.', 'noindex' => $manage, 'canonical' => $manage ? null : route('alerts.create')])
@section('content')
<div style="max-width:620px">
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
    <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="sr">
  @endunless
  <label for="a-cat">المجال</label>
  <select id="a-cat" name="category_id"><option value="">كل المجالات</option>
    @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $s->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>
  <label for="a-country">الدولة</label>
  <select id="a-country" name="country_id"><option value="">كل الدول</option>
    @foreach($countries as $c)<option value="{{ $c->id }}" @selected(old('country_id', $s->country_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>
  <label for="a-loc">المدينة</label>
  <select id="a-loc" name="location_id"><option value="">كل المدن</option>
    @foreach($locations as $country => $ls)<optgroup label="{{ $country }}">@foreach($ls as $l)<option value="{{ $l->id }}" @selected(old('location_id', $s->location_id) == $l->id)>{{ $l->name }}</option>@endforeach</optgroup>@endforeach</select>
  <label for="a-freq">ابعتلي</label>
  <select id="a-freq" name="frequency">@foreach(\App\Models\Subscriber::FREQUENCIES as $k => $v)<option value="{{ $k }}" @selected(old('frequency', $s->frequency) === $k)>{{ $v }}</option>@endforeach</select>
  <input type="hidden" name="alerts" value="0"><input type="hidden" name="newsletter" value="0">
  @if($manage)<label class="chk"><input type="checkbox" name="alerts" value="1" @checked($s->alerts)> تنبيهات الوظايف</label>@else<input type="hidden" name="alerts" value="1">@endif
  <label class="chk"><input type="checkbox" name="newsletter" value="1" @checked(old('newsletter', $s->newsletter))> النشرة البريدية (نصايح التوظيف والسيرة الذاتية، مرة كل فترة)</label>
  <button class="btn" style="margin-top:14px">{{ $manage ? 'احفظ' : 'اشترك' }}</button>
</form>
@if($manage)<p class="small"><a href="{{ route('alerts.unsubscribe', $s->token) }}" style="color:var(--muted)">إلغاء الاشتراك من كل حاجة</a></p>@endif
</div>
@endsection
