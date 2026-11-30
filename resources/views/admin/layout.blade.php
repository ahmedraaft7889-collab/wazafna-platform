<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'لوحة التحكم' }} | {{ config('wazafna.name') }}</title>
<link rel="preload" href="/fonts/plex-arabic-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/admin.css') }}?v={{ @filemtime(public_path('assets/admin.css')) }}">
@stack('head')
</head>
<body>
@php
  $me = auth()->user();
  $is = fn (...$p) => request()->routeIs(...$p) ? 'item on' : 'item';
  $isPath = fn ($p) => request()->is($p) ? 'item on' : 'item';
  $pending = \App\Models\JobListing::where('status', 'pending')->count();
@endphp
<div class="shell">
  <input type="checkbox" id="nav-t" class="nav-t" aria-hidden="true" tabindex="-1">
  <aside class="side" aria-label="القايمة الرئيسية">
    <a class="brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/icon-192.png') }}" alt="" width="34" height="34"><span>وظفنا<small>لوحة التحكم</small></span></a>
    <nav>
      <a class="{{ $is('admin.dashboard') }}" href="{{ route('admin.dashboard') }}"><i class="i i-home"></i>الرئيسية</a>
      <div class="grp">المحتوى</div>
      <a class="{{ $is('admin.jobs.*') }}" href="{{ route('admin.jobs.index') }}"><i class="i i-jobs"></i>الوظائف @if($pending)<span class="count" title="مستنية مراجعة">{{ $pending }}</span>@endif</a>
      <a class="{{ $is('admin.posts.*') }}" href="{{ route('admin.posts.index') }}"><i class="i i-posts"></i>المقالات</a>
      <a class="{{ $is('admin.pages.*') }}" href="{{ route('admin.pages.index') }}"><i class="i i-pages"></i>الصفحات</a>
      <a class="{{ $is('admin.companies.*') }}" href="{{ route('admin.companies.index') }}"><i class="i i-company"></i>الشركات</a>
      <a class="{{ request()->routeIs('admin.social.index', 'admin.social.retry', 'admin.social.whatsapp') ? 'item on' : 'item' }}" href="{{ route('admin.social.index') }}"><i class="i i-share"></i>السوشيال</a>
      <div class="grp">التصنيفات</div>
      <a class="{{ $isPath('admin/terms/locations*') }}" href="{{ route('admin.terms.index', 'locations') }}"><i class="i i-pin"></i>المدن</a>
      <a class="{{ $isPath('admin/terms/categories*') }}" href="{{ route('admin.terms.index', 'categories') }}"><i class="i i-tag"></i>التخصصات</a>
      <a class="{{ $isPath('admin/terms/post-categories*') }}" href="{{ route('admin.terms.index', 'post-categories') }}"><i class="i i-folder"></i>أقسام المقالات</a>
      @if($me->isAdmin())
        <div class="grp">الفلوس والإعلانات</div>
        <a class="{{ $is('admin.billing.*', 'admin.companies.plan') }}" href="{{ route('admin.billing.index') }}"><i class="i i-card"></i>المدفوعات</a>
        <a class="{{ $is('admin.plans.*') }}" href="{{ route('admin.plans.index') }}"><i class="i i-package"></i>الباقات</a>
        <a class="{{ $is('admin.ads.index', 'admin.ads.edit', 'admin.ads.update') }}" href="{{ route('admin.ads.index') }}"><i class="i i-megaphone"></i>أماكن الإعلانات</a>
        <a class="{{ $is('admin.ads.report') }}" href="{{ route('admin.ads.report') }}"><i class="i i-chart"></i>تقارير الإعلانات</a>
        <div class="grp">التسويق</div>
        <a class="{{ $is('admin.subscribers.*') }}" href="{{ route('admin.subscribers.index') }}"><i class="i i-users"></i>المشتركين</a>
        <a class="{{ $is('admin.newsletters.*') }}" href="{{ route('admin.newsletters.index') }}"><i class="i i-send"></i>النشرة البريدية</a>
        <div class="grp">الإعدادات</div>
        <a class="{{ $is('admin.redirects.*') }}" href="{{ route('admin.redirects.index') }}"><i class="i i-redirect"></i>التحويلات 301</a>
        <a class="{{ $is('admin.mail.*') }}" href="{{ route('admin.mail.settings') }}"><i class="i i-mail"></i>إعدادات الإيميل</a>
        <a class="{{ $is('admin.social.settings*') }}" href="{{ route('admin.social.settings') }}"><i class="i i-share"></i>مفاتيح السوشيال</a>
        <a class="{{ $is('admin.users.*') }}" href="{{ route('admin.users.index') }}"><i class="i i-team"></i>الفريق</a>
        <a class="{{ $is('admin.activity.*') }}" href="{{ route('admin.activity.index') }}"><i class="i i-activity"></i>سجل النشاط</a>
      @endif
    </nav>
    <div class="me">
      <span class="av" aria-hidden="true">{{ mb_substr($me->name, 0, 1) }}</span>
      <div style="min-width:0"><b>{{ $me->name }}</b><span>{{ $me->isAdmin() ? 'مدير' : 'محرر' }}</span></div>
      <form method="post" action="{{ route('admin.logout') }}" style="margin-inline-start:auto">@csrf<button class="out" title="خروج" aria-label="خروج"><i class="i i-logout"></i></button></form>
    </div>
  </aside>
  <label for="nav-t" class="scrim" aria-hidden="true"></label>
  <div style="min-width:0">
    <header class="top">
      <label for="nav-t" class="icon-btn burger" aria-label="افتح القايمة"><i class="i i-menu"></i></label>
      <div class="ttl"><h1>{{ $title ?? 'لوحة التحكم' }}</h1>@hasSection('subtitle')<div class="sub">@yield('subtitle')</div>@endif</div>
      <div class="acts">
        <form class="qs" method="get" action="{{ route('admin.jobs.index') }}" role="search"><i class="i i-search"></i><input type="search" name="q" placeholder="دوّر في الوظائف" aria-label="دوّر في الوظائف"></form>
        @yield('actions')
        <a class="icon-btn" href="{{ url('/') }}" target="_blank" rel="noopener" title="فتح الموقع" aria-label="فتح الموقع"><i class="i i-external"></i></a>
      </div>
    </header>
    <main>
      @if(session('ok'))<div class="flash" role="status"><i class="i i-check"></i>{{ session('ok') }}</div>@endif
      @if($errors->any())<div class="flash bad" role="alert"><i class="i i-alert"></i>فيه {{ $errors->count() }} خانة محتاجة تتظبط. شوف الرسايل الحمرا تحت.</div>@endif
      @yield('content')
    </main>
  </div>
</div>
@stack('scripts')
<script>
/* سجل النشاط: نبضة كل دقيقة والتاب ظاهر (عشان مدة القعدة)، وتحديث لايف لأي جزء عليه data-live */
(function () {
  var t = (document.querySelector('meta[name=csrf-token]') || {}).content;
  function ping() { if (document.visibilityState === 'visible') fetch('{{ route('admin.activity.ping') }}', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': t } }).catch(function () {}); }
  setInterval(ping, 60000);
  document.addEventListener('visibilitychange', ping);
  var live = document.querySelector('[data-live]');
  if (live) setInterval(function () {
    if (document.visibilityState !== 'visible') return;
    fetch(location.href, { credentials: 'same-origin', headers: { 'X-Admin-Live': '1' } }).then(function (r) { return r.ok ? r.text() : null; }).then(function (h) {
      var n = h && new DOMParser().parseFromString(h, 'text/html').querySelector('[data-live]');
      if (n) live.innerHTML = n.innerHTML;
    }).catch(function () {});
  }, 15000);
})();
</script>
</body>
</html>
