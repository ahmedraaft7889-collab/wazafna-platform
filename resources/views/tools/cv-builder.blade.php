@extends('layouts.app', [
  'title' => 'منشئ السيرة الذاتية مجانًا (ATS) | تصميم CV احترافي PDF',
  'description' => 'أنشئ سيرتك الذاتية بالعربي أو الإنجليزي مجانًا وبدون تسجيل، متوافقة مع أنظمة ATS وجاهزة للتحميل كملف PDF فورًا على وظفنا.',
  'canonical' => route('tools.cv'),
  'schema' => $schema,
])

@push('head')
<link rel="stylesheet" href="{{ asset('assets/cv-builder.css') }}?v={{ filemtime(public_path('assets/cv-builder.css')) }}">
@endpush

@section('content')
<section class="band-h">
  <div>
    <h1>منشئ السيرة الذاتية مجانًا (ATS)</h1>
    <p>اختار القالب، اكتب بياناتك (أو جرّب المثال الجاهز)، وحمّل سيرتك الذاتية PDF احترافية متوافقة مع أنظمة الشركات مجانًا.</p>
  </div>
</section>

<div class="cv-wrap">
  <button type="button" class="btn cv-peek" id="cv-peek" aria-controls="cv-stage" aria-expanded="false">معاينة السيرة</button>
  <div class="card form cv-form">
    <div class="cv-bar">
      <h2 style="margin:0;font-size:18px">بيانات السيرة الذاتية</h2>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button type="button" class="btn ghost" id="cv-sample" style="min-height:34px;padding:4px 12px;font-size:13px">عبّي مثال جاهز</button>
        <button type="button" class="btn line" id="cv-dir-btn" style="min-height:34px;padding:4px 12px;font-size:13px">English (LTR)</button>
        <button type="button" class="btn line" id="cv-reset" style="min-height:34px;padding:4px 12px;font-size:13px">مسح</button>
      </div>
    </div>

    <div class="cv-tpls" role="group" aria-label="قالب السيرة الذاتية">
      <button type="button" class="btn line on" data-tpl="modern" style="min-height:34px;padding:4px 12px;font-size:13px">حديث (Modern)</button>
      <button type="button" class="btn line" data-tpl="classic" style="min-height:34px;padding:4px 12px;font-size:13px">كلاسيك (ATS رسمي)</button>
      <button type="button" class="btn line" data-tpl="compact" style="min-height:34px;padding:4px 12px;font-size:13px">مكثف (صفحة واحدة)</button>
    </div>

    <div class="grid g2">
      <div><label for="cv-name">الاسم بالكامل</label><input id="cv-name" data-cv="name" placeholder="أحمد محمد علي"></div>
      <div><label for="cv-title">المسمى الوظيفي</label><input id="cv-title" data-cv="title" placeholder="محاسب مالي أول"></div>
      <div><label for="cv-email">البريد الإلكتروني</label><input id="cv-email" data-cv="email" type="email" dir="ltr" placeholder="name@example.com"></div>
      <div><label for="cv-phone">رقم الهاتف / واتساب</label><input id="cv-phone" data-cv="phone" dir="ltr" placeholder="+966 50 000 0000"></div>
      <div><label for="cv-city">المدينة والدولة</label><input id="cv-city" data-cv="city" placeholder="الرياض، السعودية"></div>
      <div><label for="cv-link">رابط LinkedIn أو أعمالك (اختياري)</label><input id="cv-link" data-cv="link" dir="ltr" placeholder="linkedin.com/in/username"></div>
    </div>

    <label for="cv-summary">الملخص المهني</label>
    <textarea id="cv-summary" data-cv="summary" rows="3" placeholder="خبرة 5 سنوات في ... وحاصل على ... أسعى للمساهمة في ..."></textarea>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px">
      <h3 style="margin:0;font-size:16px">الخبرات العملية</h3>
      <button type="button" class="btn ghost" id="add-exp" style="min-height:34px;padding:4px 12px;font-size:13px">+ أضف خبرة</button>
    </div>
    <div id="exp-list"></div>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px">
      <h3 style="margin:0;font-size:16px">التعليم والمؤهلات</h3>
      <button type="button" class="btn ghost" id="add-edu" style="min-height:34px;padding:4px 12px;font-size:13px">+ أضف مؤهل</button>
    </div>
    <div id="edu-list"></div>

    <label for="cv-certs">الشهادات والدورات (اختياري — كل شهادة في سطر)</label>
    <textarea id="cv-certs" data-cv="certs" rows="2" placeholder="شهادة SOCPA / المحاسبة الإدارية - 2023"></textarea>

    <label for="cv-skills">المهارات (افصل بينها بفاصلة)</label>
    <input id="cv-skills" data-cv="skills" placeholder="Excel المتقدم، SAP، إعداد الميزانيات، التحليل المالي، إدارة الفريق">

    <label for="cv-langs">اللغات</label>
    <input id="cv-langs" data-cv="langs" placeholder="العربية (اللغة الأم)، الإنجليزية (جيد جدًا)">

    <div class="cv-pdf-tip" role="note">
      <b>إزاي تحفظها PDF؟</b> الزرار بيفتح نافذة الطباعة، ومنها:
      <ol>
        <li>من «الطابعة / Destination» اختار <b>Save as PDF</b> (أو «حفظ بتنسيق PDF»).</li>
        <li>من «More settings» شيل علامة <b>Headers and footers</b>.</li>
        <li>دوس <b>Save</b> وهيتحفظ الملف على جهازك.</li>
      </ol>
      <span class="small muted">على الآيفون: Print ثم Share ثم Save to Files.</span>
    </div>
    <div class="cta-row" style="margin-top:12px">
      <button type="button" class="btn lg" id="cv-print">حفظ السيرة كملف PDF</button>
    </div>
  </div>

  <div class="cv-stage" id="cv-stage">
    <div class="cv-sheet tpl-modern" id="cv-sheet" dir="rtl">
      <div class="cv-head">
        <h2 id="p-name">اسمك الكامل</h2>
        <div class="cv-role" id="p-title">المسمى الوظيفي</div>
        <div class="cv-meta" id="p-meta"></div>
      </div>
      <div class="cv-sec" id="p-sum-sec"><h3 data-lbl="summary">الملخص المهني</h3><p id="p-summary" style="margin:0"></p></div>
      <div class="cv-sec" id="p-exp-sec"><h3 data-lbl="exp">الخبرات العملية</h3><div id="p-exp"></div></div>
      <div class="cv-sec" id="p-edu-sec"><h3 data-lbl="edu">التعليم والمؤهلات</h3><div id="p-edu"></div></div>
      <div class="cv-sec" id="p-certs-sec"><h3 data-lbl="certs">الشهادات والدورات</h3><ul class="cv-bullets" id="p-certs"></ul></div>
      <div class="cv-sec" id="p-skills-sec"><h3 data-lbl="skills">المهارات</h3><div class="cv-tags" id="p-skills"></div></div>
      <div class="cv-sec" id="p-langs-sec"><h3 data-lbl="langs">اللغات</h3><p id="p-langs" style="margin:0"></p></div>
    </div>
  </div>
</div>

<section class="card sec cv-faq">
  <h2>أسئلة شائعة عن منشئ السيرة الذاتية</h2>
  @foreach($faq as $q)
    <h3 style="font-size:16px;margin:14px 0 4px">{{ $q['q'] }}</h3>
    <p class="muted" style="margin:0">{{ $q['a'] }}</p>
  @endforeach
  <div class="cta-row" style="margin-top:20px">
    <a class="btn" href="{{ route('jobs.index') }}">تصفّح أحدث الوظائف</a>
    <a class="btn line" href="{{ route('tools.eos') }}">حاسبة نهاية الخدمة</a>
  </div>
</section>

@push('bottom')
<script src="{{ asset('assets/cv-builder.js') }}?v={{ filemtime(public_path('assets/cv-builder.js')) }}"></script>
@endpush
@endsection
