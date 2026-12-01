@extends('admin.layout', ['title' => 'مفاتيح السوشيال'])
@section('content')
<p class="muted">حط مفاتيح كل شبكة هنا، وهي بتتحفظ متشفّرة. كل شبكة بتشتغل لوحدها أول ما مفاتيحها تكمل، والشبكة اللي مفاتيحها ناقصة الموقع بيتخطاها. <a href="https://claude.ai/artifact/QNurV3U1J1XUrPQy4zb6XD" target="_blank" rel="noopener">إزاي أجيب المفاتيح؟</a></p>
@if(session('err'))<div class="flash bad">{{ session('err') }}</div>@endif
<form method="post" action="{{ route('admin.social.settings.update') }}" id="keys">@csrf @method('put')</form>
@foreach($groups as $net => $fields)
  <div class="card">
    <h2 style="display:flex;align-items:center;gap:8px">{{ $names[$net] ?? ($net === 'gemini' ? 'جيميناي (نص البوستات)' : ($net === 'backgrounds' ? 'خلفيات استوديو البوستات' : $net)) }}
      @if(!in_array($net, ['whatsapp', 'gemini', 'google', 'backgrounds'], true))<span class="badge {{ ($enabled[$net] ?? false) ? 'good' : '' }}">{{ ($enabled[$net] ?? false) ? 'متفعّل' : 'ناقص مفاتيح' }}</span>@endif
    </h2>
    @foreach($fields as $key => $f)
      <div class="field">
        <label for="f-{{ $key }}">{{ $f['label'] }}</label>
        @if($f['secret'])
          <input id="f-{{ $key }}" form="keys" name="s[{{ $key }}]" type="password" autocomplete="off" dir="ltr" placeholder="{{ $f['masked'] ? 'محفوظ '.$f['masked'].' (سيبه فاضي عشان يفضل زي ما هو)' : '' }}">
          @if($f['masked'])<label class="check" style="font-weight:400;margin-top:4px"><input type="checkbox" form="keys" name="clear[{{ $key }}]" value="1"> امسح المفتاح ده</label>@endif
        @else
          <input id="f-{{ $key }}" form="keys" name="s[{{ $key }}]" type="text" value="{{ old('s.'.$key, $f['value']) }}" dir="ltr">
        @endif
        @if($f['hint'])<div class="hint">{{ $f['hint'] }}</div>@endif
        @error('s.'.$key)<div class="err">{{ $message }}</div>@enderror
      </div>
    @endforeach
    @if(in_array($net, ['telegram', 'facebook'], true))
      <form method="post" action="{{ route('admin.social.settings.check', $net) }}">@csrf<button class="btn ghost sm">جرّب المفاتيح المحفوظة (من غير نشر)</button></form>
    @endif
  </div>
@endforeach
<div style="position:sticky;bottom:0;background:var(--bg);padding:12px 0;display:flex;gap:8px"><button class="btn" form="keys">احفظ المفاتيح</button> <a class="btn ghost" href="{{ route('admin.social.index') }}">رجوع للسوشيال</a></div>
@endsection
