@extends('layouts.app', ['title' => 'نسيت كلمة المرور', 'noindex' => true])

@section('content')
<div class="auth one">
  <form class="card form auth-f" method="post" action="{{ route('password.email') }}">
    @csrf
    <h1>نسيت كلمة المرور؟</h1>
    <p class="muted">اكتب البريد الإلكتروني اللي عملت بيه الحساب، وهنبعتلك عليه لينك تعمل منه كلمة مرور جديدة.</p>
    @if(session('ok'))<p class="ok-msg card" role="status">{{ session('ok') }}</p>@endif
    <label for="email">البريد الإلكتروني</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr" autofocus>
    @error('email')<p class="err" role="alert">{{ $message }}</p>@enderror
    <button class="btn lg block" type="submit">ابعتلي لينك التغيير</button>
    <p class="alt">افتكرتها؟ <a href="{{ route('login') }}">ارجع لتسجيل الدخول</a></p>
  </form>
</div>
@endsection
