@extends('mail.layout', ['title' => 'أكّد اشتراكك'])
@section('body')
<p style="margin:0 0 12px">أهلًا،</p>
<p style="margin:0 0 16px">طلبت تنبيهات <b>{{ $s->label() }}</b> على وظفنا ({{ \App\Models\Subscriber::FREQUENCIES[$s->frequency] ?? '' }}). دوس على الزرار عشان نبدأ نبعتلك:</p>
<p style="margin:0 0 16px"><a href="{{ $confirmUrl }}" style="display:inline-block;background:#105DC7;color:#fff;padding:12px 22px;border-radius:10px;font-weight:bold;text-decoration:none">أكّد الاشتراك</a></p>
<p style="margin:0;font-size:14px;color:#64748b">لو مش إنت اللي طلبت، تجاهل الإيميل ده ومش هيوصلك حاجة.</p>
@endsection
