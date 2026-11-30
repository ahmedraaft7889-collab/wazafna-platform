@extends('layouts.app', ['title' => 'حسابي', 'noindex' => true])

@section('content')
<div class="acc-h card">
  <span class="logo-box mono" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
  <div><h1>أهلًا {{ $user->name }}</h1><p class="muted">{{ $user->email }} · عضو من {{ $user->created_at?->locale('ar')->translatedFormat('F Y') }}</p></div>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn line" type="submit">خروج</button></form>
</div>
@if(session('ok'))<p class="card ok-msg" role="status">{{ session('ok') }}</p>@endif

<div class="acc">
  <div class="acc-m">
    <section class="card acc-alert">
      <div class="acc-t"><span class="fi"><i class="ic i-bell"></i></span><div><h2>تنبيهات الوظايف</h2>
      @if($sub && $sub->confirmed_at && ! $sub->unsubscribed_at)
        <p class="muted">شغّالة: بنبعتلك <b>{{ $sub->label() }}</b> {{ \App\Models\Subscriber::FREQUENCIES[$sub->frequency] ?? '' }} على {{ $sub->email }}.</p></div></div>
        <div class="acc-btns"><a class="btn" href="{{ route('alerts.edit', $sub->token) }}">غيّر المجال أو المدينة</a><a class="btn line" href="{{ route('alerts.unsubscribe', $sub->token) }}">وقّف التنبيهات</a></div>
      @elseif($sub && ! $sub->confirmed_at && ! $sub->unsubscribed_at)
        <p class="muted">مستنية التأكيد: بعتنالك إيميل على {{ $sub->email }}، دوس فيه على «أكّد الاشتراك». (بص في الـ Spam لو مش لاقيه)</p></div></div>
        <div class="acc-btns"><a class="btn line" href="{{ route('alerts.create') }}">ابعت إيميل التأكيد تاني</a></div>
      @else
        <p class="muted">اختار مجالك ومدينتك، ونبعتلك الوظايف الجديدة على {{ $user->email }} أول بأول.</p></div></div>
        <div class="acc-btns"><a class="btn" href="{{ route('alerts.create') }}">فعّل التنبيهات</a></div>
      @endif
    </section>

    <section class="sec" style="margin-top:24px">
      <div class="sec-h"><h2>وظايف جديدة ليك</h2><a class="more" href="{{ route('jobs.index') }}">كل الوظائف<i class="ic i-back"></i></a></div>
      <div class="list">@foreach($jobs as $job) @include('partials.job-card') @endforeach</div>
    </section>
  </div>

  <aside class="acc-s" id="settings">
    <form class="card form" method="post" action="{{ route('account.profile') }}">
      @csrf @method('put')
      <h2>بياناتي</h2>
      <label for="name">الاسم بالكامل</label>
      <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
      @error('name')<p class="err" role="alert">{{ $message }}</p>@enderror
      <label for="email">البريد الإلكتروني</label>
      <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email" dir="ltr">
      @error('email')<p class="err" role="alert">{{ $message }}</p>@enderror
      <button class="btn block" type="submit">احفظ البيانات</button>
    </form>
    <form class="card form" method="post" action="{{ route('account.password') }}">
      @csrf @method('put')
      <h2>كلمة المرور</h2>
      <label for="current_password">كلمة المرور الحالية</label>
      <input id="current_password" type="password" name="current_password" required autocomplete="current-password" dir="ltr">
      @error('current_password', 'pw')<p class="err" role="alert">{{ $message }}</p>@enderror
      <label for="password">كلمة المرور الجديدة</label>
      <input id="password" type="password" name="password" required autocomplete="new-password" dir="ltr" minlength="8">
      @error('password', 'pw')<p class="err" role="alert">{{ $message }}</p>@enderror
      <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
      <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr">
      <button class="btn line block" type="submit">غيّر كلمة المرور</button>
    </form>
  </aside>
</div>
@endsection
