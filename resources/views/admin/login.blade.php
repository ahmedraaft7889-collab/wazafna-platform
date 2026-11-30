<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>دخول لوحة التحكم | {{ config('wazafna.name') }}</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f1f5f9;font-family:system-ui,"Segoe UI",Tahoma,"Noto Sans Arabic",sans-serif;color:#0f172a}
form{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px;width:min(380px,92vw)}
h1{font-size:22px;margin:0 0 18px}h1 span{color:#105DC7}label{display:block;font-weight:600;margin:12px 0 4px;font-size:14px}
input[type=email],input[type=password]{width:100%;box-sizing:border-box;font:inherit;padding:10px;border:1px solid #cbd5e1;border-radius:8px;text-align:left}
button{margin-top:18px;width:100%;background:#105DC7;color:#fff;border:0;border-radius:8px;padding:11px;font:inherit;font-weight:700;cursor:pointer}
.err{color:#b91c1c;font-size:14px;margin-top:8px}.rem{display:flex;gap:6px;align-items:center;font-weight:400;margin-top:12px}
</style>
</head>
<body>
<form method="post" action="{{ route('admin.login.post') }}">
  @csrf
  <img src="{{ asset('images/logo.webp') }}" width="162" height="40" alt="وظفنا" style="display:block;margin:0 0 10px">
  <h1>لوحة التحكم</h1>
  <label for="email">الإيميل</label>
  <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr">
  <label for="password">كلمة المرور</label>
  <input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr">
  <label class="rem"><input type="checkbox" name="remember" value="1"> افتكرني</label>
  @error('email')<div class="err" role="alert">{{ $message }}</div>@enderror
  @if(session('ok'))<div style="color:#0E7A3E;font-size:14px;margin-top:8px" role="status">{{ session('ok') }}</div>@endif
  <button type="submit">دخول</button>
  <a href="{{ route('password.request') }}" style="display:block;text-align:center;margin-top:14px;font-size:14px;color:#105DC7">نسيت كلمة المرور؟</a>
</form>
</body>
</html>
