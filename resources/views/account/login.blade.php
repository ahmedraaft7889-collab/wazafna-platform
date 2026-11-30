@extends('layouts.app', ['title' => 'تسجيل الدخول', 'noindex' => true])

@section('content')
<div class="auth">
  <form class="card form auth-f" method="post" action="{{ route('login.post') }}">
    @csrf
    <h1>أهلًا بيك تاني</h1>
    <p class="muted">ادخل بحسابك، سواء باحث عن وظيفة أو شركة.</p>
    @if(session('ok'))<p class="ok-msg card" role="status">{{ session('ok') }}</p>@endif
    <label for="email">البريد الإلكتروني</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" dir="ltr" autofocus>
    @error('email')<p class="err" role="alert">{{ $message }}</p>@enderror
    <div class="lbl-row"><label for="password">كلمة المرور</label><a href="{{ route('password.request') }}">نسيت كلمة المرور؟</a></div>
    <input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr">
    <label class="chk"><input type="checkbox" name="remember" value="1"> افتكرني على الجهاز ده</label>
    <button class="btn lg block" type="submit">ادخل</button>
    <p class="alt">معندكش حساب؟ <a href="{{ route('register') }}">اعمل حساب مجانًا</a></p>
  </form>
  @include('account.side')
</div>
@endsection
