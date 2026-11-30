@extends('mail.layout', ['title' => 'تغيير كلمة المرور'])
@section('body')
<p style="margin:0 0 12px">أهلًا {{ $name }}،</p>
<p style="margin:0 0 16px">وصلنا طلب لتغيير كلمة المرور بتاعة حسابك على وظفنا. دوس على الزرار واكتب كلمة مرور جديدة:</p>
<p style="margin:0 0 16px"><a href="{{ $url }}" style="display:inline-block;background:#105DC7;color:#fff;padding:12px 22px;border-radius:10px;font-weight:bold;text-decoration:none">غيّر كلمة المرور</a></p>
<p style="margin:0;font-size:14px;color:#64748b">اللينك شغال لمدة ساعة. لو مش إنت اللي طلبت، تجاهل الإيميل ده وكلمة المرور هتفضل زي ما هي.</p>
@endsection
