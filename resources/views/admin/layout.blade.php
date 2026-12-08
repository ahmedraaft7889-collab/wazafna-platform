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
  // صفحات العرض بتتحدث لوحدها؛ صفحات الإضافة والتعديل والإعدادات لأ (عشان ماتمسحش اللي بتكتبه)
  $live = request()->isMethod('GET') && ! request()->routeIs('*.create', '*.edit', 'admin.mail.settings', 'admin.social.settings', 'admin.google.settings', 'admin.billing.receipt');
@endphp
<div class="shell">
  <input type="checkbox" id="nav-t" class="nav-t" aria-hidden="true" tabindex="-1">
  <aside class="side" aria-label="القايمة الرئيسية">
    <a class="brand" href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/icon-192.png') }}" alt="" width="34" height="34"><span>وظفنا<small>لوحة التحكم</small></span></a>
    <nav>
      <a class="{{ $is('admin.dashboard') }}" href="{{ route('admin.dashboard') }}"><i class="i i-home"></i>الرئيسية</a>
      <div class="grp">المحتوى</div>
      <a class="{{ $is('admin.jobs.*') }}" href="{{ route('admin.jobs.index') }}"><i class="i i-jobs"></i>الوظائف @if($pending)<span class="count" title="مستنية مراجعة" data-live-count>{{ $pending }}</span>@endif</a>
      <a class="{{ $is('admin.posts.*') }}" href="{{ route('admin.posts.index') }}"><i class="i i-posts"></i>المقالات</a>
      <a class="{{ $is('admin.pages.*') }}" href="{{ route('admin.pages.index') }}"><i class="i i-pages"></i>الصفحات</a>
      <a class="{{ $is('admin.companies.*') }}" href="{{ route('admin.companies.index') }}"><i class="i i-company"></i>الشركات</a>
      <a class="{{ request()->routeIs('admin.social.index', 'admin.social.retry', 'admin.social.whatsapp') ? 'item on' : 'item' }}" href="{{ route('admin.social.index') }}"><i class="i i-share"></i>السوشيال</a>
      <div class="grp">التصنيفات</div>
      <a class="{{ $isPath('admin/terms/locations*') }}" href="{{ route('admin.terms.index', 'locations') }}"><i class="i i-pin"></i>المدن</a>
      <a class="{{ $isPath('admin/terms/categories*') }}" href="{{ route('admin.terms.index', 'categories') }}"><i class="i i-tag"></i>التخصصات</a>
      <a class="{{ $isPath('admin/terms/post-categories*') }}" href="{{ route('admin.terms.index', 'post-categories') }}"><i class="i i-folder"></i>أقسام المقالات</a>
      @if($me->isAdmin())
        <div class="grp">التقارير</div>
        <a class="{{ $is('admin.google.gsc') }}" href="{{ route('admin.google.gsc') }}"><i class="i i-search"></i>سيرش كونسول</a>
        <a class="{{ $is('admin.google.ga') }}" href="{{ route('admin.google.ga') }}"><i class="i i-chart"></i>أناليتكس</a>
        <a class="{{ $is('admin.keywords') }}" href="{{ route('admin.keywords') }}"><i class="i i-sparkles"></i>فرص الكلمات</a>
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
        <a class="{{ $is('admin.google.settings*') }}" href="{{ route('admin.google.settings') }}"><i class="i i-external"></i>ربط جوجل</a>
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
        @if($live)<span class="live-dot" title="الصفحة بتتحدث لوحدها" aria-live="polite"><i></i>مباشر</span>@endif
        <form class="qs" method="get" action="{{ route('admin.jobs.index') }}" role="search"><i class="i i-search"></i><input type="search" name="q" placeholder="دوّر في الوظائف" aria-label="دوّر في الوظائف"></form>
        @yield('actions')
        <a class="icon-btn" href="{{ url('/') }}" target="_blank" rel="noopener" title="فتح الموقع" aria-label="فتح الموقع"><i class="i i-external"></i></a>
      </div>
    </header>
    <main>
      @if(session('ok'))<div class="flash" role="status"><i class="i i-check"></i>{{ session('ok') }}</div>@endif
      @if(session('error'))<div class="flash bad" role="alert"><i class="i i-alert"></i>{{ session('error') }}</div>@endif
      @if($errors->any())<div class="flash bad" role="alert"><i class="i i-alert"></i>فيه {{ $errors->count() }} خانة محتاجة تتظبط. شوف الرسايل الحمرا تحت.</div>@endif
      <div id="live-main" @if($live) data-auto @endif>
      @yield('content')
      </div>
    </main>
  </div>
</div>
@stack('scripts')
<script>
/* نبضة كل دقيقة والتاب ظاهر (عشان مدة القعدة في سجل النشاط)، وتحديث لحظي لصفحات العرض */
(function () {
  var t = (document.querySelector('meta[name=csrf-token]') || {}).content;
  function ping() { if (document.visibilityState === 'visible') fetch('{{ route('admin.activity.ping') }}', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': t } }).catch(function () {}); }
  setInterval(ping, 60000);

  var box = document.getElementById('live-main');
  if (!box || !box.hasAttribute('data-auto')) { document.addEventListener('visibilitychange', ping); return; }
  var busy = false, last = box.innerHTML, NUM = '.k-n,.stat b,.t-n,.chart-sum b,td,.badge';

  // لو بتكتب في خانة أو غيّرت فلتر ومادوستش، مانغيرش الصفحة تحتك
  function editing() {
    var a = document.activeElement;
    if (a && box.contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) return true;
    return Array.prototype.some.call(box.querySelectorAll('input,textarea,select'), function (f) {
      if (f.type === 'hidden') return false;
      if (f.tagName === 'SELECT') return Array.prototype.some.call(f.options, function (o) { return o.selected !== o.defaultSelected; });
      if (f.type === 'checkbox' || f.type === 'radio') return f.checked !== f.defaultChecked;
      return f.value !== f.defaultValue;
    });
  }

  function refresh() {
    if (busy || document.visibilityState !== 'visible' || editing()) return;
    busy = true;
    fetch(location.href, { credentials: 'same-origin', headers: { 'X-Admin-Live': '1' } })
      .then(function (r) { return r.ok && !r.redirected ? r.text() : null; })
      .then(function (h) {
        if (!h || editing()) return;
        var doc = new DOMParser().parseFromString(h, 'text/html');
        var n = doc.getElementById('live-main');
        if (!n) return;
        var html = n.innerHTML;
        if (html !== last) {
          var before = Array.prototype.map.call(box.querySelectorAll(NUM), function (e) { return e.textContent; });
          // العناصر اللي عليها data-live-keep (زي الخريطة) بتفضل زي ما هي بحالتها
          var keep = Array.prototype.slice.call(box.querySelectorAll('[data-live-keep][id]'));
          box.innerHTML = html; last = html;
          keep.forEach(function (k) { var n = document.getElementById(k.id); if (n) n.replaceWith(k); });
          document.dispatchEvent(new CustomEvent('live:swap'));
          Array.prototype.forEach.call(box.querySelectorAll(NUM), function (e, i) {
            if (before[i] !== undefined && before[i] !== e.textContent) { e.classList.add('bump'); setTimeout(function () { e.classList.remove('bump'); }, 1600); }
          });
        }
        var c = doc.querySelector('[data-live-count]'), old = document.querySelector('[data-live-count]');
        var link = document.querySelector('.side a[href$="/admin/jobs"]');
        if (old && c) old.textContent = c.textContent;
        else if (old && !c) old.remove();
        else if (!old && c && link) link.appendChild(document.importNode(c, true));
      })
      .catch(function () {})
      .then(function () { busy = false; });
  }
  setInterval(refresh, 8000);
  document.addEventListener('visibilitychange', function () { ping(); refresh(); });
})();
</script>
@include('partials.password-eye')
</body>
</html>
