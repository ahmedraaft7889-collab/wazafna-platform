@extends('layouts.app', ['title' => 'إنشاء حساب', 'noindex' => true])

@php($t = old('type', $type))
@section('content')
<div class="auth">
  <form class="card form auth-f reg" method="post" action="{{ route('register.post') }}">
    @csrf
    <h1>اعمل حسابك مجانًا</h1>
    <fieldset class="who">
      <legend>إنت مين؟</legend>
      <input type="radio" name="type" id="t-seeker" value="seeker" class="sr" @checked($t !== 'company')>
      <label for="t-seeker"><i class="ic i-user"></i><b>باحث عن وظيفة</b><small>تنبيهات ووظايف تناسبك</small></label>
      <input type="radio" name="type" id="t-company" value="company" class="sr" @checked($t === 'company')>
      <label for="t-company"><i class="ic i-bldg"></i><b>شركة</b><small>انشر وظايف واستقبل متقدمين</small></label>
    </fieldset>
    <input type="hidden" name="plan" value="{{ old('plan', $plan) }}">
    <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="sr">

    <div class="co-only">
      <label for="company">اسم الشركة</label>
      <input id="company" type="text" name="company" value="{{ old('company') }}" autocomplete="organization">
      @error('company')<p class="err">{{ $message }}</p>@enderror
    </div>
    <label for="name"><span class="co-only">اسمك (المسؤول عن التوظيف)</span><span class="se-only">اسمك</span></label>
    <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
    @error('name')<p class="err">{{ $message }}</p>@enderror
    <label for="email">الإيميل</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr">
    @error('email')<p class="err">{{ $message }}</p>@enderror
    <div class="co-only two">
      <div><label for="phone">رقم الجوال</label><input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" dir="ltr" placeholder="9665xxxxxxxx">@error('phone')<p class="err">{{ $message }}</p>@enderror</div>
      <div><label for="country_id">الدولة</label><select id="country_id" name="country_id">@foreach($countries as $c)<option value="{{ $c->id }}" @selected(old('country_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    </div>
    <div class="two">
      <div><label for="password">الباسورد</label><input id="password" type="password" name="password" required autocomplete="new-password" dir="ltr" aria-describedby="pw-h"><small id="pw-h" class="hint">8 حروف على الأقل</small>@error('password')<p class="err">{{ $message }}</p>@enderror</div>
      <div><label for="password_confirmation">أكّد الباسورد</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr"></div>
    </div>
    <button class="btn lg block" type="submit"><span class="se-only">اعمل حسابي</span><span class="co-only">سجّل شركتك</span></button>
    <p class="alt">عندك حساب؟ <a href="{{ route('login') }}">ادخل</a></p>
  </form>
  @include('account.side')
</div>
@endsection
