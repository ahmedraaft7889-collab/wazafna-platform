@extends('layouts.app', ['title' => 'حسابي', 'noindex' => true])

@section('content')
<div class="acc-h card">
  <span class="logo-box mono" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
  <div><h1>أهلًا {{ $user->name }}</h1><p class="muted">{{ $user->email }}</p></div>
  <form method="post" action="{{ route('logout') }}">@csrf<button class="btn line" type="submit">خروج</button></form>
</div>
@if(session('ok'))<p class="card ok-msg" role="status">{{ session('ok') }}</p>@endif
<div class="grid g3 acc-a">
  <a class="card fcard" href="{{ route('alerts.create') }}"><span class="fi"><i class="ic i-bell"></i></span><b>تنبيهات الوظايف</b><small>اختار مجالك ومدينتك ونبعتلك الجديد على الإيميل</small></a>
  <a class="card fcard t1" href="{{ route('jobs.index') }}"><span class="fi"><i class="ic i-search"></i></span><b>دوّر على وظيفة</b><small>كل الوظايف المتاحة في السعودية والخليج ومصر</small></a>
  @if($tg = config('wazafna.social.telegram'))<a class="card fcard t3" href="{{ $tg }}" target="_blank" rel="noopener"><span class="fi"><i class="ic i-send"></i></span><b>قناة تليجرام</b><small>الوظايف أول بأول على موبايلك</small></a>@endif
</div>
<section class="sec">
  <div class="sec-h"><h2>وظايف جديدة ليك</h2><a class="more" href="{{ route('jobs.index') }}">كل الوظائف<i class="ic i-back"></i></a></div>
  <div class="grid g2">@foreach($jobs as $job) @include('partials.job-card') @endforeach</div>
</section>
@endsection
