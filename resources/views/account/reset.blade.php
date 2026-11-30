@extends('layouts.app', ['title' => 'كلمة مرور جديدة', 'noindex' => true])

@section('content')
<div class="auth one">
  <form class="card form auth-f" method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h1>اكتب كلمة مرور جديدة</h1>
    <p class="muted">8 حروف على الأقل. بعد ما تحفظها هتدخل بيها على طول.</p>
    <label for="email">البريد الإلكتروني</label>
    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username" dir="ltr">
    @error('email')<p class="err" role="alert">{{ $message }}</p>@enderror
    <label for="password">كلمة المرور الجديدة</label>
    <input id="password" type="password" name="password" required autocomplete="new-password" dir="ltr" minlength="8">
    @error('password')<p class="err" role="alert">{{ $message }}</p>@enderror
    <label for="password_confirmation">تأكيد كلمة المرور</label>
    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr">
    <button class="btn lg block" type="submit">احفظ كلمة المرور</button>
  </form>
</div>
@endsection
