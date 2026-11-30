<!doctype html>
<html lang="ar" dir="rtl">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $title ?? 'وظفنا' }}</title></head>
<body style="margin:0;background:#f1f5f9;font-family:Tahoma,'Segoe UI',Arial,sans-serif;color:#0f172a;direction:rtl">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9"><tr><td align="center" style="padding:24px 12px">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:12px;border:1px solid #e2e8f0">
    <tr><td style="padding:20px 24px;border-bottom:3px solid #105DC7" align="right">
      <a href="{{ url('/') }}"><img src="{{ asset('images/logo-email.png') }}" width="162" height="40" alt="وظفنا" style="display:block;width:162px;height:40px;border:0"></a>
    </td></tr>
    <tr><td style="padding:20px 24px;font-size:16px;line-height:1.8" align="right">
      @yield('body')
    </td></tr>
    <tr><td style="padding:16px 24px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;line-height:1.7" align="right">
      @isset($unsubscribeUrl)
      الإيميل ده وصلك لأنك اشتركت في وظفنا.
      <a href="{{ $unsubscribeUrl }}" style="color:#64748b">إلغاء الاشتراك</a>
      @else
      الإيميل ده وصلك من وظفنا عشان طلب على حسابك.
      @endisset
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
