@extends('admin.layout', ['title' => 'ربط جوجل'])
@section('content')
<p class="muted">عشان صفحتي <a href="{{ route('admin.google.gsc') }}">سيرش كونسول</a> و<a href="{{ route('admin.google.ga') }}">أناليتكس</a> يشتغلوا، الموقع بيقرا الأرقام من جوجل بـ «حساب خدمة» (service account) صلاحيته قراءة بس. المفتاح بيتحفظ متشفّر ومابيظهرش تاني.</p>
@if(session('err'))<div class="flash bad">{{ session('err') }}</div>@endif

@if($email)
<div class="card">
  <h2>إيميل حساب الخدمة</h2>
  <p class="muted small" style="margin-top:0">ضيف الإيميل ده كمستخدم في المكانين دول، وإلا جوجل هيرفض:</p>
  <p dir="ltr" style="font-weight:700;word-break:break-all;background:var(--sunken);padding:10px 12px;border-radius:8px;user-select:all">{{ $email }}</p>
  <ul class="small" style="margin:0;padding-inline-start:18px;line-height:2">
    <li>سيرش كونسول: Settings ← Users and permissions ← Add user، والصلاحية Restricted.
      @if($gsc[1])<span class="badge bad">{{ $gsc[1] }}</span>@elseif($gsc[0])<span class="badge good">شغال</span>@endif</li>
    <li>أناليتكس: Admin ← Property access management ← + ← Add users، والدور Viewer.
      @if($ga[1])<span class="badge bad">{{ $ga[1] }}</span>@elseif($ga[0])<span class="badge good">شغال</span>@endif</li>
  </ul>
</div>
@endif

<form method="post" action="{{ route('admin.google.settings.update') }}" class="card">
  @csrf @method('put')
  <div class="field">
    <label for="f-key">ملف مفتاح حساب الخدمة (JSON)</label>
    <textarea id="f-key" name="key" rows="6" dir="ltr" autocomplete="off" spellcheck="false" style="font-family:monospace;font-size:12px" placeholder="{{ $saved ? 'محفوظ. سيبه فاضي عشان يفضل زي ما هو' : '{ "type": "service_account", ... }' }}"></textarea>
    <div class="hint">افتح ملف الـ JSON اللي نزل من Google Cloud بـ Notepad، وانسخ كل اللي فيه هنا.</div>
    @if($saved)<label class="check" style="font-weight:400;margin-top:4px"><input type="checkbox" name="clear" value="1"> امسح المفتاح</label>@endif
    @error('key')<div class="err">{{ $message }}</div>@enderror
  </div>
  <div class="field">
    <label for="f-site">موقع سيرش كونسول</label>
    <input id="f-site" name="site" type="text" dir="ltr" value="{{ old('site', $site) }}">
    <div class="hint">sc-domain:wazafna.com لو الموقع متوثّق بالدومين (زي عندنا)، أو https://wazafna.com/</div>
    @error('site')<div class="err">{{ $message }}</div>@enderror
  </div>
  <div class="field">
    <label for="f-prop">رقم الـ Property في أناليتكس</label>
    <input id="f-prop" name="property" type="text" dir="ltr" inputmode="numeric" value="{{ old('property', $property) }}">
    <div class="hint">أرقام بس، من Admin ← Property details (مش كود G-XXXX).</div>
    @error('property')<div class="err">{{ $message }}</div>@enderror
  </div>
  <button class="btn">احفظ وجرّب</button>
</form>
@endsection
