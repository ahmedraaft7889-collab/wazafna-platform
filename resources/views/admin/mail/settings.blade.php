@extends('admin.layout', ['title' => 'إعدادات الإيميل'])
@section('content')
<p class="muted">الإيميلات اللي الموقع بيبعتها (تنبيهات الوظايف، تأكيد الاشتراك، نسيت كلمة المرور، النشرة، رسايل «تواصل معنا») بتطلع من هنا. الإعدادات دي نفس اللي في إضافة WP Mail SMTP على الووردبريس (Brevo)، فحط نفس اسم الدخول والمفتاح. كل حاجة بتتحفظ متشفّرة.</p>
@if(session('err'))<div class="flash bad">{{ session('err') }}</div>@endif
<div class="card">
  <h2 style="display:flex;align-items:center;gap:8px">الحالة
    <span class="badge {{ $ready ? 'good' : '' }}">{{ $ready ? 'بيبعت عن طريق SMTP' : 'بيبعت من السيرفر (ممكن يروح Spam)' }}</span>
  </h2>
  <form method="post" action="{{ route('admin.mail.settings.test') }}">@csrf<button class="btn ghost sm">ابعتلي إيميل تجربة على {{ auth()->user()->email }}</button></form>
</div>
<form method="post" action="{{ route('admin.mail.settings.update') }}" class="card">
  @csrf @method('put')
  @foreach($fields as $key => $f)
    <div class="field">
      <label for="f-{{ $key }}">{{ $f['label'] }}</label>
      @if($f['secret'])
        <input id="f-{{ $key }}" name="s[{{ $key }}]" type="password" autocomplete="off" dir="ltr" placeholder="{{ $f['masked'] ? 'محفوظ '.$f['masked'].' (سيبه فاضي عشان يفضل زي ما هو)' : '' }}">
        @if($f['masked'])<label class="check" style="font-weight:400;margin-top:4px"><input type="checkbox" name="clear[{{ $key }}]" value="1"> امسحه</label>@endif
      @else
        <input id="f-{{ $key }}" name="s[{{ $key }}]" type="text" value="{{ old('s.'.$key, $f['value']) }}" dir="{{ $key === 'mail_from_name' ? 'rtl' : 'ltr' }}">
      @endif
      @if($f['hint'])<div class="hint">{{ $f['hint'] }}</div>@endif
      @error('s.'.$key)<div class="err">{{ $message }}</div>@enderror
    </div>
  @endforeach
  <button class="btn">احفظ</button>
</form>
@endsection
