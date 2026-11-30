<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'لوحة التحكم' }} | {{ config('wazafna.name') }}</title>
<style>
:root{--blue:#105DC7;--blue-50:#eaf2fd;--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--bg:#f1f5f9;--card:#fff;--green:#15803d;--amber:#b45309;--red:#b91c1c;--r:10px}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,"Segoe UI",Tahoma,"Noto Sans Arabic","Geeza Pro",sans-serif;color:var(--ink);background:var(--bg);font-size:15px;line-height:1.6}
a{color:var(--blue);text-decoration:none}a:hover{text-decoration:underline}
.shell{display:grid;grid-template-columns:220px 1fr;min-height:100vh}
aside.side{background:#0F244E;color:#cbd5e1;padding:16px 10px;position:sticky;top:0;height:100vh;overflow:auto}
aside.side .logo{display:flex;align-items:center;gap:8px;color:#fff;font-weight:800;font-size:20px;padding:0 10px 14px}aside.side .logo span{color:#3C9AE9}aside.side .logo img{width:30px;height:30px}
aside.side a.item{display:block;color:#cbd5e1;padding:7px 10px;border-radius:8px;font-weight:600}
aside.side a.item:hover,aside.side a.item.on{background:#1a3570;color:#fff;text-decoration:none}
aside.side .grp{font-size:12px;color:#64748b;padding:14px 10px 4px}
.top{display:flex;align-items:center;gap:12px;padding:12px 24px;background:#fff;border-bottom:1px solid var(--line)}
.top h1{font-size:19px;margin:0;flex:1}
main{padding:20px 24px 60px;max-width:1400px}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:16px;margin-bottom:16px}
.card h2{font-size:16px;margin:0 0 12px}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--blue);color:#fff;border:0;border-radius:8px;padding:8px 16px;font:inherit;font-weight:700;cursor:pointer;white-space:nowrap}
.btn:hover{text-decoration:none;filter:brightness(1.08)}.btn.ghost{background:var(--blue-50);color:var(--blue)}.btn.danger{background:#fef2f2;color:var(--red)}.btn.sm{padding:4px 10px;font-size:13px}
table{width:100%;border-collapse:collapse;background:#fff}th,td{text-align:right;padding:9px 10px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:13px;color:var(--muted);font-weight:600;background:#f8fafc}tr:hover td{background:#fafcff}
.tbl{border:1px solid var(--line);border-radius:var(--r);overflow:auto}
label{display:block;font-weight:600;font-size:14px;margin:0 0 4px}
input[type=text],input[type=email],input[type=url],input[type=number],input[type=password],input[type=datetime-local],input[type=date],select,textarea{width:100%;font:inherit;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:var(--ink)}
input:focus,select:focus,textarea:focus,.editor-area:focus{outline:2px solid #93c5fd;outline-offset:0;border-color:#93c5fd}
input[dir=ltr]{text-align:left}
.field{margin-bottom:14px}.hint{font-size:13px;color:var(--muted);margin-top:3px}.err{color:var(--red);font-size:13px;margin-top:3px}
.row{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr))}
.check{display:flex;align-items:center;gap:6px;font-weight:600}
.flash{background:#f0fdf4;border:1px solid #bbf7d0;color:var(--green);padding:10px 14px;border-radius:var(--r);margin-bottom:16px}
.flash.bad{background:#fef2f2;border-color:#fecaca;color:var(--red)}
.badge{display:inline-block;border-radius:999px;padding:0 9px;font-size:12px;font-weight:700;background:#f1f5f9;color:var(--muted)}
.badge.published,.badge.good{background:#dcfce7;color:var(--green)}.badge.draft{background:#f1f5f9}.badge.pending,.badge.warn{background:#fef3c7;color:var(--amber)}.badge.bad,.badge.expired{background:#fee2e2;color:var(--red)}
.filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.filters input,.filters select{width:auto;min-width:200px}
.stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin-bottom:16px}
.stat{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:14px;color:var(--ink)}.stat b{display:block;font-size:26px;color:var(--blue)}.stat:hover{text-decoration:none;border-color:#93c5fd}
.edit-grid{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:16px;align-items:start}
.edit-grid .sticky{position:sticky;top:12px}
.pager{display:flex;gap:6px;margin-top:14px;flex-wrap:wrap}.pager a,.pager span{padding:4px 11px;border:1px solid var(--line);border-radius:8px;background:#fff}
.muted{color:var(--muted)}.small{font-size:13px}
@media(max-width:1100px){.edit-grid{grid-template-columns:1fr}.edit-grid .sticky{position:static}}
@media(max-width:800px){.shell{grid-template-columns:1fr}aside.side{position:static;height:auto;display:flex;flex-wrap:wrap;gap:4px;padding:10px}aside.side .grp{display:none}aside.side .logo{width:100%;padding-bottom:6px}main{padding:14px}.top{padding:10px 14px}}
</style>
@stack('head')
</head>
<body>
<div class="shell">
  <aside class="side">
    @php $is = fn ($p) => request()->routeIs($p) ? 'item on' : 'item'; @endphp
    <a class="logo" href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/icon-192.png') }}" alt="">وظ<span>فنا</span></a>
    <a class="{{ $is('admin.dashboard') }}" href="{{ route('admin.dashboard') }}">الرئيسية</a>
    <div class="grp">المحتوى</div>
    <a class="{{ $is('admin.jobs.*') }}" href="{{ route('admin.jobs.index') }}">الوظائف</a>
    <a class="{{ $is('admin.posts.*') }}" href="{{ route('admin.posts.index') }}">المقالات</a>
    <a class="{{ $is('admin.pages.*') }}" href="{{ route('admin.pages.index') }}">الصفحات</a>
    <a class="{{ $is('admin.companies.*') }}" href="{{ route('admin.companies.index') }}">الشركات</a>
    <a class="{{ $is('admin.social.*') }}" href="{{ route('admin.social.index') }}">السوشيال</a>
    <div class="grp">التصنيفات</div>
    <a class="{{ request()->is('admin/terms/locations*') ? 'item on' : 'item' }}" href="{{ route('admin.terms.index', 'locations') }}">المدن</a>
    <a class="{{ request()->is('admin/terms/categories*') ? 'item on' : 'item' }}" href="{{ route('admin.terms.index', 'categories') }}">التخصصات</a>
    <a class="{{ request()->is('admin/terms/post-categories*') ? 'item on' : 'item' }}" href="{{ route('admin.terms.index', 'post-categories') }}">أقسام المقالات</a>
    @if(auth()->user()->isAdmin())
      <div class="grp">الإدارة</div>
      <a class="{{ $is('admin.billing.*') }}" href="{{ route('admin.billing.index') }}">المدفوعات</a>
      <a class="{{ $is('admin.redirects.*') }}" href="{{ route('admin.redirects.index') }}">التحويلات 301</a>
      <a class="{{ request()->routeIs('admin.ads.index', 'admin.ads.edit') ? 'item on' : 'item' }}" href="{{ route('admin.ads.index') }}">أماكن الإعلانات</a>
      <a class="{{ $is('admin.plans.*') }}" href="{{ route('admin.plans.index') }}">الباقات</a>
      <a class="{{ $is('admin.mail.*') }}" href="{{ route('admin.mail.settings') }}">إعدادات الإيميل</a>
      <div class="grp">التسويق</div>
      <a class="{{ $is('admin.subscribers.*') }}" href="{{ route('admin.subscribers.index') }}">المشتركين</a>
      <a class="{{ $is('admin.newsletters.*') }}" href="{{ route('admin.newsletters.index') }}">النشرة البريدية</a>
      <a class="{{ $is('admin.ads.report') }}" href="{{ route('admin.ads.report') }}">تقارير الإعلانات</a>
      <div class="grp">&nbsp;</div>
      <a class="{{ $is('admin.users.*') }}" href="{{ route('admin.users.index') }}">الفريق</a>
      <a class="{{ $is('admin.activity.*') }}" href="{{ route('admin.activity.index') }}">سجل النشاط</a>
    @endif
    <div class="grp">&nbsp;</div>
    <a class="item" href="{{ url('/') }}" target="_blank" rel="noopener">فتح الموقع ↗</a>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="item" style="background:none;border:0;font:inherit;color:#cbd5e1;cursor:pointer;width:100%;text-align:right">خروج</button></form>
  </aside>
  <div>
    <div class="top"><h1>{{ $title ?? 'لوحة التحكم' }}</h1>@yield('actions')<span class="muted small">{{ auth()->user()->name }}</span></div>
    <main>
      @if(session('ok'))<div class="flash" role="status">{{ session('ok') }}</div>@endif
      @if($errors->any())<div class="flash bad" role="alert">فيه {{ $errors->count() }} خانة محتاجة تتظبط. شوف الرسايل الحمرا تحت.</div>@endif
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
