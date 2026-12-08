@php
    $siteName = config('wazafna.name');
    $pageTitle = trim(($title ?? '') !== '' ? $title.' | '.$siteName : $siteName.' – '.config('wazafna.tagline'));
    $pageDesc = \App\Support\Seo::cutWords(html_entity_decode(strip_tags($description ?? config('wazafna.description'))), 155);
    $canonicalUrl = $canonical ?? url()->current();
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
@if($adsClient = config('wazafna.adsense_client'))<meta name="google-adsense-account" content="{{ $adsClient }}">@endif
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDesc }}">
<link rel="canonical" href="{{ $canonicalUrl }}">
@isset($markdown)<link rel="alternate" type="text/markdown" href="{{ $markdown }}">@endisset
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
<link rel="preload" href="{{ asset('fonts/plex-arabic-400.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fonts/plex-arabic-700.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/site.css') }}?v={{ filemtime(public_path('assets/site.css')) }}">
@stack('head')
</head>
<body>
<a class="sr" href="#content">تخطّي للمحتوى</a>
<header class="top">
  <div class="wrap">
    <a class="logo" href="{{ url('/') }}"><img src="{{ asset('images/logo.webp') }}" width="153" height="38" alt="{{ $siteName }}"></a>
    <input type="checkbox" id="nav-t" class="sr nav-t" aria-label="فتح القائمة">
    <label for="nav-t" class="burger" aria-hidden="true"><span></span><span></span><span></span></label>
    <nav class="main" aria-label="القائمة الرئيسية">
      @foreach([[url('/'), 'الرئيسية', 'home'], [route('jobs.index'), 'الوظائف', 'jobs.index'], [route('companies.index'), 'الشركات', 'companies.*'], [route('blog.index'), 'المقالات', 'blog.*'], [route('jobs.field', 'education'), 'وظائف التعليم', null], [route('jobs.field', 'government'), 'وظائف حكومية', null], [route('tools.cv'), 'السيرة الذاتية', 'tools.cv'], [route('tools.eos'), 'نهاية الخدمة', 'tools.eos']] as [$href, $label, $rt])
        <a href="{{ $href }}" @if(($rt && request()->routeIs($rt)) || url()->current() === $href) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>
    <div class="acts">
      @if($me = \App\Support\Viewer::user())
        <a class="btn ghost" href="{{ $me->isStaff() ? route('admin.dashboard') : route('account') }}"><i class="ic i-user"></i>{{ $me->isEmployer() ? 'لوحة الشركة' : ($me->isStaff() ? 'لوحة التحكم' : 'حسابي') }}</a>
      @else
        <a class="btn line" href="{{ route('login') }}">دخول</a>
        <a class="btn" href="{{ route('register') }}">إنشاء حساب</a>
      @endif
    </div>
  </div>
</header>

<main id="content">
  <div class="wrap">
    @if(isset($crumbs) && empty($hideCrumbs))
      <nav class="crumbs" aria-label="مسار التنقل">
        @foreach($crumbs as [$name, $link])
          <span>@if(!$loop->last)<a href="{{ $link }}">{{ $name }}</a>@else{{ \Illuminate\Support\Str::limit($name, 60) }}@endif</span>
        @endforeach
      </nav>
    @endif
    @yield('content')
  </div>
</main>

<footer>
  <div class="wrap cols">
    <div class="f-brand"><img src="{{ asset('images/logo.webp') }}" width="141" height="35" alt="{{ $siteName }}" loading="lazy" style="filter:brightness(0) invert(1)"><p>{{ config('wazafna.tagline') }}. التقديم مجاني دايمًا للباحثين عن عمل.</p></div>
    <div><h4>وظائف حسب الدولة</h4><ul>
      @foreach(\App\Models\Country::where('active', true)->orderBy('sort')->get() as $c)
        <li><a href="{{ route('jobs.place', $c->slug) }}">وظائف {{ $c->name }}</a></li>
      @endforeach
    </ul></div>
    <div><h4>روابط</h4><ul>
      <li><a href="{{ route('jobs.index') }}">أحدث الوظائف</a></li>
      <li><a href="{{ route('companies.index') }}">الشركات</a></li>
      <li><a href="{{ route('blog.index') }}">المقالات</a></li>
      <li><a href="{{ route('stats') }}">أرقام سوق العمل</a></li>
      <li><a href="{{ route('tools.cv') }}">منشئ السيرة الذاتية</a></li>
      <li><a href="{{ route('tools.eos') }}">حاسبة نهاية الخدمة</a></li>
      <li><a href="{{ route('alerts.create') }}">تنبيهات الوظائف بالإيميل</a></li>
      <li><a href="{{ route('employers') }}">للشركات: الباقات والأسعار</a></li>
      <li><a href="{{ route('register', ['type' => 'company']) }}">سجّل شركتك</a></li>
      <li><a href="{{ route('login') }}">تسجيل الدخول</a></li>
    </ul></div>
    <div><h4>روابط مهمة</h4><ul>
      <li><a href="{{ url('/about') }}">من نحن</a></li>
      <li><a href="{{ url('/terms') }}">الشروط والأحكام</a></li>
      <li><a href="{{ url('/privacy-policy') }}">سياسة الخصوصية</a></li>
      <li><a href="{{ url('/contact') }}">تواصل معنا</a></li>
    </ul></div>
    <div><h4>تابعنا</h4><ul>
      @foreach(array_filter(config('wazafna.social')) as $net => $link)
        <li><a href="{{ $link }}" rel="noopener" target="_blank">{{ ['telegram'=>'تليجرام','whatsapp'=>'قناة واتساب','facebook'=>'فيسبوك','x'=>'X','linkedin'=>'لينكد إن','pinterest'=>'بنترست'][$net] ?? $net }}</a></li>
      @endforeach
    </ul></div>
  </div>
  <div class="wrap f-bot"><span>© {{ now()->year }} {{ $siteName }}. كل الحقوق محفوظة.</span><span>وظفنا مابياخدش فلوس من الباحثين عن عمل.</span></div>
</footer>
<nav class="tabbar" aria-label="التنقل السريع">
  @foreach([[url('/'), 'الرئيسية', 'home', 'home'], [route('jobs.index'), 'الوظائف', 'brief', 'jobs.*'], [route('jobs.index').'#q', 'بحث', 'search', null], [route('alerts.create'), 'التنبيهات', 'bell', 'alerts.*'], [\App\Support\Viewer::user() ? route('account') : route('login'), 'حسابي', 'user', 'account*']] as [$href, $label, $ic, $rt])
    <a href="{{ $href }}" @if($rt && request()->routeIs($rt)) aria-current="page" @endif><i class="ic i-{{ $ic }}"></i><span>{{ $label }}</span></a>
  @endforeach
</nav>
@if($tgFab = config('wazafna.social.telegram'))<a class="fab" href="{{ $tgFab }}" target="_blank" rel="noopener" ><i class="ic i-send"></i><span class="fab-t"><b>وظايف جديدة كل يوم</b>تابعنا على تليجرام</span></a>@endif
@stack('bottom')
<script>(function(){var t='{{ \App\Support\SpamGuard::token() }}',d=0;function f(){if(d)return;d=1;document.querySelectorAll('input[name=_h]').forEach(function(i){i.value=t})}['pointerdown','keydown','touchstart','focusin'].forEach(function(e){document.addEventListener(e,f,{passive:true,capture:true})})})();</script>
@include('partials.deferred-scripts')
@if(request()->routeIs('login', 'register', 'password.*', 'account', 'account.*'))@include('partials.password-eye')@endif
</body>
</html>
