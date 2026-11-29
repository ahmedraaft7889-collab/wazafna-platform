@php
    $siteName = config('wazafna.name');
    $pageTitle = trim(($title ?? '') !== '' ? $title.' | '.$siteName : $siteName.' – '.config('wazafna.tagline'));
    $pageDesc = \Illuminate\Support\Str::limit(strip_tags($description ?? config('wazafna.description')), 158, '');
    $canonicalUrl = $canonical ?? url()->current();
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDesc }}">
<link rel="canonical" href="{{ $canonicalUrl }}">
<meta name="robots" content="{{ (($noindex ?? false) || config('wazafna.staging')) ? 'noindex, follow' : 'index, follow, max-snippet:-1, max-image-preview:large' }}">
<meta property="og:locale" content="ar_AR">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
<meta property="og:title" content="{{ $title ?? $siteName }}">
<meta property="og:description" content="{{ $pageDesc }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ $ogImage ?? asset('images/og.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<link rel="alternate" type="text/plain" title="llms.txt" href="{{ url('/llms.txt') }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('images/favicon-32.png') }}" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
<meta name="theme-color" content="#105DC7">
@isset($schema)<script type="application/ld+json">{!! $schema !!}</script>@endisset
<style>
:root{--blue:#105DC7;--blue-50:#eaf2fd;--navy:#0F244E;--ink:#0f172a;--muted:#475569;--line:#e2e8f0;--bg:#f8fafc;--card:#fff;--green:#15803d;--radius:12px}
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%}
body{margin:0;font-family:system-ui,"Segoe UI",Tahoma,"Noto Sans Arabic","Geeza Pro",sans-serif;color:var(--ink);background:var(--bg);line-height:1.7;font-size:16px}
a{color:var(--blue);text-decoration:none}a:hover{text-decoration:underline}
img{max-width:100%;height:auto}
.wrap{max-width:1120px;margin:0 auto;padding:0 16px}
header.top{background:#fff;border-bottom:1px solid var(--line);position:sticky;top:0;z-index:20}
header.top .wrap{display:flex;align-items:center;gap:20px;height:60px}
.logo{display:flex;align-items:center}.logo img{display:block;height:40px;width:auto}
nav.main{display:flex;gap:18px;flex:1}nav.main a{color:var(--ink);font-weight:600}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--blue);color:#fff;border:0;border-radius:10px;padding:10px 18px;font-weight:700;font-size:15px;cursor:pointer;font-family:inherit}
.btn:hover{text-decoration:none;filter:brightness(1.08)}.btn.ghost{background:var(--blue-50);color:var(--blue)}.btn.green{background:var(--green)}
main{min-height:60vh;padding:24px 0 48px}
h1{font-size:28px;line-height:1.4;margin:0 0 12px}h2{font-size:21px;margin:28px 0 12px}h3{font-size:17px;margin:0}
.muted{color:var(--muted)}.small{font-size:14px}
.crumbs{font-size:14px;color:var(--muted);margin-bottom:14px;display:flex;flex-wrap:wrap;gap:6px}.crumbs a{color:var(--muted)}.crumbs span+span:before{content:"‹";margin-left:6px}
.grid{display:grid;gap:14px}.g2{grid-template-columns:repeat(auto-fill,minmax(320px,1fr))}.g4{grid-template-columns:repeat(auto-fill,minmax(160px,1fr))}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--radius);padding:16px}
.job{display:flex;gap:12px;align-items:flex-start}.job:hover{border-color:#93c5fd}
.job img,.ph{width:48px;height:48px;border-radius:10px;object-fit:contain;background:#f1f5f9;flex:none}
.job h3 a{color:var(--ink)}.meta{display:flex;flex-wrap:wrap;gap:6px 12px;font-size:14px;color:var(--muted);margin-top:4px}
.tag{display:inline-block;background:var(--blue-50);color:var(--blue);border-radius:999px;padding:1px 10px;font-size:13px;font-weight:600}
.tag.hot{background:#fef2f2;color:#b91c1c}.tag.feat{background:#fefce8;color:#a16207}
.hero{background:linear-gradient(180deg,#eff6ff,#f8fafc);padding:36px 0 28px;margin:-24px 0 24px}
.hero h1{font-size:32px}.search{display:flex;gap:8px;background:#fff;border:1px solid var(--line);border-radius:14px;padding:8px;margin-top:16px}
.search input{flex:1;border:0;font:inherit;padding:8px 10px;min-width:0;background:transparent}.search input:focus{outline:none}
.stats{display:flex;gap:24px;margin-top:14px;font-size:15px}.stats b{font-size:20px;color:var(--blue)}
.pill{display:block;background:#fff;border:1px solid var(--line);border-radius:10px;padding:10px 12px;color:var(--ink);font-weight:600}.pill small{color:var(--muted);font-weight:400}
.layout{display:grid;grid-template-columns:1fr 320px;gap:24px}@media(max-width:900px){.layout{grid-template-columns:1fr}}
.prose{font-size:17px}.prose h2{font-size:20px}.prose ul{padding-right:20px}.prose img{border-radius:10px}
.facts{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;margin:16px 0}
.facts div{background:var(--bg);border-radius:10px;padding:10px}.facts small{display:block;color:var(--muted);font-size:13px}.facts b{font-size:15px}
.apply-bar{position:sticky;bottom:0;background:#fff;border-top:1px solid var(--line);padding:10px 16px;display:none;gap:8px;z-index:15}
@media(max-width:900px){.apply-bar{display:flex}.apply-bar .btn{flex:1}h1{font-size:23px}.hero h1{font-size:25px}header.top .wrap{flex-wrap:wrap;height:auto;padding-top:8px;padding-bottom:8px;gap:8px 12px}.logo{flex:1}nav.main{order:3;flex-basis:100%;overflow-x:auto;white-space:nowrap;gap:16px;font-size:15px;padding-bottom:2px}}
.form label{display:block;font-weight:600;margin:12px 0 4px}.form input[type=email],.form select{width:100%;font:inherit;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff}.form .chk{display:flex;gap:8px;align-items:center;font-weight:400}.err{color:#b91c1c;font-size:14px}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}.alert-box{scroll-margin-top:120px;margin:20px 0;background:var(--blue-50);border-color:#c7dcf7}
.ad{margin:16px 0;display:flex;justify-content:center;align-items:center;overflow:hidden}
.pager{display:flex;gap:6px;justify-content:center;margin-top:24px}.pager a,.pager span{padding:6px 12px;border:1px solid var(--line);border-radius:8px;background:#fff}
footer{background:var(--navy);color:#cbd5e1;padding:32px 0;font-size:14px}footer a{color:#e2e8f0}footer .cols{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:20px}footer h4{color:#fff;margin:0 0 8px}
footer ul{list-style:none;padding:0;margin:0}footer li{margin:4px 0}
</style>
@stack('head')
</head>
<body>
<header class="top">
  <div class="wrap">
    <a class="logo" href="{{ url('/') }}"><img src="{{ asset('images/logo.webp') }}" width="162" height="40" alt="{{ $siteName }}"></a>
    <nav class="main" aria-label="القائمة الرئيسية">
      <a href="{{ route('jobs.index') }}">الوظائف</a>
      <a href="{{ route('jobs.place', 'saudi-arabia') }}">وظائف السعودية</a>
      <a href="{{ route('jobs.place', 'egypt') }}">وظائف مصر</a>
      <a href="{{ route('companies.index') }}">الشركات</a>
      <a href="{{ route('blog.index') }}">المقالات</a>
    </nav>
    <a class="btn" href="{{ route('employers') }}">انشر وظيفة</a>
  </div>
</header>

<main>
  <div class="wrap">
    @isset($crumbs)
      <nav class="crumbs" aria-label="مسار التنقل">
        @foreach($crumbs as [$name, $link])
          <span>@if(!$loop->last)<a href="{{ $link }}">{{ $name }}</a>@else{{ \Illuminate\Support\Str::limit($name, 60) }}@endif</span>
        @endforeach
      </nav>
    @endisset
    @yield('content')
  </div>
</main>

<footer>
  <div class="wrap cols">
    <div><h4 style="display:flex;align-items:center;gap:8px"><img src="{{ asset('images/icon-192.png') }}" width="32" height="32" alt="" loading="lazy">وظفنا</h4><p>{{ config('wazafna.tagline') }}. التقديم مجاني دايمًا للباحثين عن عمل.</p></div>
    <div><h4>وظائف حسب الدولة</h4><ul>
      @foreach(\App\Models\Country::where('active', true)->orderBy('sort')->get() as $c)
        <li><a href="{{ route('jobs.place', $c->slug) }}">وظائف {{ $c->name }}</a></li>
      @endforeach
    </ul></div>
    <div><h4>روابط</h4><ul>
      <li><a href="{{ route('jobs.index') }}">أحدث الوظائف</a></li>
      <li><a href="{{ route('companies.index') }}">الشركات</a></li>
      <li><a href="{{ route('blog.index') }}">المقالات</a></li>
      <li><a href="{{ route('alerts.create') }}">تنبيهات الوظائف بالإيميل</a></li>
      <li><a href="{{ route('employers') }}">للشركات: انشر وظيفة</a></li>
      <li><a href="{{ route('employer.login') }}">دخول الشركات</a></li>
    </ul></div>
    <div><h4>تابعنا</h4><ul>
      @foreach(array_filter(config('wazafna.social')) as $net => $link)
        <li><a href="{{ $link }}" rel="noopener" target="_blank">{{ ['telegram'=>'تليجرام','whatsapp'=>'قناة واتساب','facebook'=>'فيسبوك','x'=>'X','linkedin'=>'لينكد إن','pinterest'=>'بنترست'][$net] ?? $net }}</a></li>
      @endforeach
    </ul></div>
  </div>
  <div class="wrap small" style="margin-top:20px">© {{ now()->year }} {{ $siteName }}</div>
</footer>
@stack('bottom')
@include('partials.deferred-scripts')
</body>
</html>
