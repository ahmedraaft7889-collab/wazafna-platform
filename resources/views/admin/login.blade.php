<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>دخول لوحة التحكم | {{ config('wazafna.name') }}</title>
<link rel="stylesheet" href="{{ asset('assets/admin.css') }}?v={{ @filemtime(public_path('assets/admin.css')) }}">
<style>
.auth{min-height:100vh;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr)}
.auth-art{background:var(--navy);color:#c3cde3;padding:48px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden}
.auth-art:after{content:"";position:absolute;inset-inline-end:-160px;bottom:-160px;width:420px;height:420px;border-radius:50%;border:56px solid rgba(60,154,233,.10)}
.auth-art .brand{display:flex;align-items:center;gap:10px;color:#fff;font-weight:700;font-size:20px}
.auth-art .brand img{width:40px;height:40px;border-radius:12px;background:#fff;padding:5px}
.auth-art h2{color:#fff;font-size:30px;margin:0 0 10px;letter-spacing:-.01em;max-width:420px}
.auth-art p{margin:0;max-width:400px;line-height:1.8}
.auth-art small{color:#6b7ca3}
.auth-form{display:grid;place-items:center;padding:32px 20px;background:var(--bg)}
.auth-form form{width:min(400px,100%);background:var(--surface);border:1px solid var(--line);border-radius:var(--r-lg);padding:32px;box-shadow:var(--sh)}
.auth-form h1{font-size:22px;margin:0 0 4px}
.auth-form .lead{color:var(--muted);margin:0 0 24px}
.auth-form .btn{width:100%;min-height:44px;margin-top:8px}
.auth-form .rem{display:flex;gap:8px;align-items:center;font-weight:600;margin:4px 0 12px}
.auth-form .forgot{display:block;text-align:center;margin-top:16px;font-size:13.5px;font-weight:600}
@media(max-width:860px){.auth{grid-template-columns:1fr}.auth-art{display:none}}
</style>
</head>
<body>
<div class="auth">
  <div class="auth-art">
    <div class="brand"><img src="{{ asset('images/icon-192.png') }}" alt="" width="40" height="40">وظفنا</div>
    <div><h2>إدارة أكبر شبكة وظايف في الخليج</h2><p>الوظايف والمقالات والشركات والإعلانات والمدفوعات، كلها من مكان واحد.</p></div>
    <small>كل دخول وكل حركة في اللوحة بتتسجل في سجل النشاط.</small>
  </div>
  <div class="auth-form">
    <form method="post" action="{{ route('admin.login.post') }}">
      @csrf
      <h1>أهلًا بيك تاني</h1>
      <p class="lead">سجّل دخولك للوحة التحكم</p>
      <div class="field"><label for="email">الإيميل</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr"></div>
      <div class="field"><label for="password">كلمة المرور</label><input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr"></div>
      <label class="rem"><input type="checkbox" name="remember" value="1"> افتكرني على الجهاز ده</label>
      @error('email')<div class="flash bad" role="alert" style="margin:0 0 12px">{{ $message }}</div>@enderror
      @if(session('ok'))<div class="flash" role="status" style="margin:0 0 12px">{{ session('ok') }}</div>@endif
      <button class="btn" type="submit">ادخل اللوحة</button>
      <a class="forgot" href="{{ route('password.request') }}">نسيت كلمة المرور؟</a>
    </form>
  </div>
</div>
@include('partials.password-eye')
</body>
</html>
