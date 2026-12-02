@extends('layouts.app', [
  'title' => 'منشئ السيرة الذاتية مجانًا (ATS) | تصميم CV احترافي PDF',
  'description' => 'أنشئ سيرتك الذاتية بالعربي أو الإنجليزي مجانًا وبدون تسجيل، متوافقة مع أنظمة ATS وجاهزة للتحميل كملف PDF فورًا على وظفنا.',
  'canonical' => route('tools.cv'),
  'schema' => $schema,
])

@push('head')
<style>
.cv-wrap{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.08fr);gap:20px;align-items:start;margin-top:16px}
.cv-bar{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.cv-tpls{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.cv-tpls button.on{background:var(--brand);color:#fff;border-color:var(--brand)}
.cv-rep{border:1px dashed #CBD5E1;border-radius:10px;padding:12px;margin-top:10px;background:#FAFCFF}
.cv-rep-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}

/* ورقة السيرة الذاتية A4 */
.cv-stage{position:sticky;top:16px}
.cv-sheet{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:34px 38px;box-shadow:var(--sh);color:#111827;font-size:13.5px;line-height:1.65;min-height:760px}
.cv-sheet *{box-sizing:border-box}
.cv-head{padding-bottom:14px;margin-bottom:16px;border-bottom:2px solid #0F244E}
.cv-sheet h2{font-size:25px;line-height:1.25;margin:0 0 3px;color:#0F244E;font-weight:700}
.cv-role{font-size:15px;color:#105DC7;font-weight:600;margin-bottom:8px}
.cv-meta{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:12.5px;color:#475569}
.cv-meta span{display:inline-flex;align-items:center;gap:4px}
.cv-sec{margin-top:16px;break-inside:avoid-page}
.cv-sec h3{font-size:13.5px;font-weight:700;letter-spacing:.2px;color:#0F244E;border-bottom:1.5px solid #E2E8F0;padding-bottom:4px;margin:0 0 10px}
.cv-item{margin-bottom:12px;break-inside:avoid}
.cv-item:last-child{margin-bottom:0}
.cv-item-h{display:flex;justify-content:space-between;align-items:baseline;gap:10px;font-weight:700;font-size:13.5px;color:#0F172A}
.cv-item-co{font-weight:600;color:#105DC7;font-size:13px;margin-top:1px}
.cv-item-h small{font-weight:500;color:#64748B;font-size:12px;white-space:nowrap}
.cv-bullets{margin:5px 0 0;padding-inline-start:18px;color:#334155;font-size:13px}
.cv-bullets li{margin-bottom:3px}
.cv-tags{display:flex;flex-wrap:wrap;gap:6px}
.cv-tags span{background:#F1F5F9;border:1px solid #E2E8F0;color:#0F172A;padding:2px 10px;border-radius:6px;font-size:12.5px;font-weight:500}

/* قالب كلاسيك رسمي */
.cv-sheet.tpl-classic .cv-head{text-align:center;border-bottom-color:#111827}
.cv-sheet.tpl-classic .cv-meta{justify-content:center}
.cv-sheet.tpl-classic .cv-role,.cv-sheet.tpl-classic .cv-item-co{color:#334155}
.cv-sheet.tpl-classic .cv-sec h3{color:#111827;border-bottom-color:#111827}
.cv-sheet.tpl-classic .cv-tags span{background:none;border:0;padding:0;font-weight:400}
.cv-sheet.tpl-classic .cv-tags span:not(:last-child)::after{content:" · ";color:#64748B;margin-inline:4px}

/* قالب حديث بشريط علوي */
.cv-sheet.tpl-modern{border-top:6px solid #105DC7}
.cv-sheet.tpl-modern .cv-sec h3{color:#105DC7;border-bottom-color:#DBEAFE}

/* قالب مكثف صفحة واحدة */
.cv-sheet.tpl-compact{padding:26px 30px;font-size:12.5px;line-height:1.55}
.cv-sheet.tpl-compact h2{font-size:22px}
.cv-sheet.tpl-compact .cv-sec{margin-top:11px}

@media(max-width:960px){.cv-wrap{grid-template-columns:1fr}.cv-stage{position:static}}
@page{size:A4;margin:12mm 14mm}
@media print{
  html,body{background:#fff!important;margin:0!important;padding:0!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  header.top,footer,.tabbar,.fab,.crumbs,.band-h,.cv-form,.cv-faq,.no-print{display:none!important}
  main,#content,.wrap,.cv-wrap,.cv-stage{margin:0!important;padding:0!important;display:block!important;max-width:none!important;width:100%!important}
  .cv-sheet{border:0!important;box-shadow:none!important;padding:0!important;border-radius:0!important;min-height:0!important}
  .cv-sheet.tpl-modern{border-top:5px solid #105DC7!important;padding-top:12px!important}
}
</style>
@endpush

@section('content')
<section class="band-h">
  <div>
    <h1>منشئ السيرة الذاتية مجانًا (ATS)</h1>
    <p>اختار القالب، اكتب بياناتك (أو جرّب المثال الجاهز)، وحمّل سيرتك الذاتية PDF احترافية متوافقة مع أنظمة الشركات مجانًا.</p>
  </div>
</section>

<div class="cv-wrap">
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

    <div class="cta-row" style="margin-top:20px">
      <button type="button" class="btn lg" id="cv-print">تحميل / حفظ كملف PDF</button>
    </div>
    <p class="small muted" style="margin-top:8px">عند نافذة الطباعة اختار <b>Save as PDF</b> وألغِ علامة <b>Headers and footers</b> لملف PDF نضيف.</p>
  </div>

  <div class="cv-stage">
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
<script>
(function(){
  var KEY='wazafna_cv_v2', rtl=true, tpl='modern';
  var L={
    ar:{summary:'الملخص المهني',exp:'الخبرات العملية',edu:'التعليم والمؤهلات',certs:'الشهادات والدورات',skills:'المهارات',langs:'اللغات',name:'اسمك الكامل',title:'المسمى الوظيفي'},
    en:{summary:'Professional Summary',exp:'Work Experience',edu:'Education',certs:'Certifications & Courses',skills:'Skills',langs:'Languages',name:'Your Full Name',title:'Job Title'}
  };
  var SAMPLE={
    name:'أحمد محمد علي',title:'محاسب مالي أول',email:'ahmed.ali@example.com',phone:'+966 50 123 4567',city:'الرياض، السعودية',link:'linkedin.com/in/ahmed-ali',
    summary:'محاسب مالي بخبرة تزيد عن 5 سنوات في إعداد القوائم المالية، الميزانيات التقديرية، وإقفال الحسابات الشهرية والسنوية وفق المعايير الدولية (IFRS) داخل السوق السعودي.',
    exp:[
      {role:'محاسب مالي أول',company:'شركة الأفق للتجارة والمقاولات',period:'يناير 2022 – الآن',desc:'إعداد القوائم المالية الشهرية والسنوية بدقة 100%\nمراجعة قيود اليومية وضبط التسويات البنكية والضريبية (VAT)\nتقليص زمن الإقفال الشهري بنسبة 30% عبر أتمتة التقارير في Excel'},
      {role:'محاسب عام',company:'مجموعة النخيل للخدمات',period:'مارس 2019 – ديسمبر 2021',desc:'متابعة حسابات الموردين والعملاء وإصدار الفواتير الإلكترونية\nإعداد تقارير التدفقات النقدية الأسبوعية للإدارة العليا'}
    ],
    edu:[{degree:'بكالوريوس التجارة – قسم المحاسبة',school:'جامعة القاهرة',year:'2018'}],
    certs:'شهادة ضريبة القيمة المضافة – هيئة الزكاة والضريبة والجمارك (2023)\nدبلوم التحليل المالي المتقدم وPower BI (2022)',
    skills:'التحليل المالي، إعداد الميزانيات، ضريبة القيمة المضافة، SAP، Excel المتقدم، IFRS',
    langs:'العربية (اللغة الأم)، الإنجليزية (جيد جدًا)'
  };
  var state={name:'',title:'',email:'',phone:'',city:'',link:'',summary:'',certs:'',skills:'',langs:'',
    exp:[{role:'',company:'',period:'',desc:''}],edu:[{degree:'',school:'',year:''}]};
  try{var saved=JSON.parse(localStorage.getItem(KEY)||'null');if(saved&&saved.exp)state=saved;}catch(e){}

  function esc(s){return String(s||'').replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  function save(){try{localStorage.setItem(KEY,JSON.stringify(state));}catch(e){}}
  function lines(txt){return String(txt||'').split(/\r?\n/).map(function(x){return x.replace(/^[-•▪\s]+/,'').trim();}).filter(Boolean);}

  function renderLists(){
    var el=document.getElementById('exp-list');el.innerHTML='';
    state.exp.forEach(function(it,i){
      var d=document.createElement('div');d.className='cv-rep';
      d.innerHTML='<div class="cv-rep-h"><b>خبرة #'+(i+1)+'</b>'+(state.exp.length>1?'<button type="button" class="btn line" data-del-exp="'+i+'" style="min-height:28px;padding:2px 8px;font-size:12px">حذف</button>':'')+'</div>'
        +'<div class="grid g2"><div><label>المسمى</label><input data-exp="'+i+':role" value="'+esc(it.role)+'" placeholder="محاسب مالي"></div>'
        +'<div><label>الشركة</label><input data-exp="'+i+':company" value="'+esc(it.company)+'" placeholder="اسم الشركة"></div></div>'
        +'<label>الفترة</label><input data-exp="'+i+':period" value="'+esc(it.period)+'" placeholder="2022 – الآن">'
        +'<label>أبرز المهام والإنجازات (كل سطر نقطة)</label><textarea data-exp="'+i+':desc" rows="3" placeholder="إعداد القوائم المالية\nمراجعة الحسابات والضرائب">'+esc(it.desc)+'</textarea>';
      el.appendChild(d);
    });
    var ed=document.getElementById('edu-list');ed.innerHTML='';
    state.edu.forEach(function(it,i){
      var d=document.createElement('div');d.className='cv-rep';
      d.innerHTML='<div class="cv-rep-h"><b>مؤهل #'+(i+1)+'</b>'+(state.edu.length>1?'<button type="button" class="btn line" data-del-edu="'+i+'" style="min-height:28px;padding:2px 8px;font-size:12px">حذف</button>':'')+'</div>'
        +'<div class="grid g2"><div><label>الدرجة / التخصص</label><input data-edu="'+i+':degree" value="'+esc(it.degree)+'" placeholder="بكالوريوس تجارة"></div>'
        +'<div><label>الجامعة / المعهد</label><input data-edu="'+i+':school" value="'+esc(it.school)+'" placeholder="جامعة القاهرة"></div></div>'
        +'<label>سنة التخرج</label><input data-edu="'+i+':year" value="'+esc(it.year)+'" placeholder="2021">';
      ed.appendChild(d);
    });
    bindInputs();
  }

  function renderPreview(){
    var t=rtl?L.ar:L.en, sh=document.getElementById('cv-sheet');
    sh.dir=rtl?'rtl':'ltr';
    sh.className='cv-sheet tpl-'+tpl;
    sh.querySelectorAll('[data-lbl]').forEach(function(x){x.textContent=t[x.dataset.lbl];});
    document.getElementById('p-name').textContent=state.name||t.name;
    document.getElementById('p-title').textContent=state.title||t.title;
    var meta=[state.city,state.phone,state.email,state.link].filter(Boolean);
    document.getElementById('p-meta').innerHTML=meta.map(function(m){return '<span>'+esc(m)+'</span>';}).join('');
    document.getElementById('p-sum-sec').hidden=!state.summary;
    document.getElementById('p-summary').textContent=state.summary;

    var exps=state.exp.filter(function(x){return x.role||x.company||x.desc;});
    document.getElementById('p-exp-sec').hidden=!exps.length;
    document.getElementById('p-exp').innerHTML=exps.map(function(x){
      var pts=lines(x.desc);
      return '<div class="cv-item"><div class="cv-item-h"><span>'+esc(x.role)+'</span><small>'+esc(x.period)+'</small></div>'
        +(x.company?'<div class="cv-item-co">'+esc(x.company)+'</div>':'')
        +(pts.length?'<ul class="cv-bullets">'+pts.map(function(p){return '<li>'+esc(p)+'</li>';}).join('')+'</ul>':'')+'</div>';
    }).join('');

    var edus=state.edu.filter(function(x){return x.degree||x.school;});
    document.getElementById('p-edu-sec').hidden=!edus.length;
    document.getElementById('p-edu').innerHTML=edus.map(function(x){
      return '<div class="cv-item"><div class="cv-item-h"><span>'+esc(x.degree)+'</span><small>'+esc(x.year)+'</small></div>'
        +(x.school?'<div class="cv-item-co">'+esc(x.school)+'</div>':'')+'</div>';
    }).join('');

    var certs=lines(state.certs);
    document.getElementById('p-certs-sec').hidden=!certs.length;
    document.getElementById('p-certs').innerHTML=certs.map(function(c){return '<li>'+esc(c)+'</li>';}).join('');

    var skills=String(state.skills||'').split(/[،,;]+/).map(function(s){return s.trim();}).filter(Boolean);
    document.getElementById('p-skills-sec').hidden=!skills.length;
    document.getElementById('p-skills').innerHTML=skills.map(function(s){return '<span>'+esc(s)+'</span>';}).join('');

    document.getElementById('p-langs-sec').hidden=!state.langs;
    document.getElementById('p-langs').textContent=state.langs;
  }

  function syncForm(){
    document.querySelectorAll('[data-cv]').forEach(function(el){el.value=state[el.dataset.cv]||'';});
  }

  function bindInputs(){
    document.querySelectorAll('[data-exp]').forEach(function(el){
      el.oninput=function(){var p=el.dataset.exp.split(':');state.exp[p[0]][p[1]]=el.value;save();renderPreview();};
    });
    document.querySelectorAll('[data-edu]').forEach(function(el){
      el.oninput=function(){var p=el.dataset.edu.split(':');state.edu[p[0]][p[1]]=el.value;save();renderPreview();};
    });
    document.querySelectorAll('[data-del-exp]').forEach(function(b){
      b.onclick=function(){state.exp.splice(+b.dataset.delExp,1);save();renderLists();renderPreview();};
    });
    document.querySelectorAll('[data-del-edu]').forEach(function(b){
      b.onclick=function(){state.edu.splice(+b.dataset.delEdu,1);save();renderLists();renderPreview();};
    });
  }

  document.querySelectorAll('[data-cv]').forEach(function(el){
    el.oninput=function(){state[el.dataset.cv]=el.value;save();renderPreview();};
  });
  document.querySelectorAll('[data-tpl]').forEach(function(b){
    b.onclick=function(){tpl=b.dataset.tpl;document.querySelectorAll('[data-tpl]').forEach(function(x){x.classList.toggle('on',x===b);});renderPreview();};
  });
  document.getElementById('add-exp').onclick=function(){state.exp.push({role:'',company:'',period:'',desc:''});save();renderLists();};
  document.getElementById('add-edu').onclick=function(){state.edu.push({degree:'',school:'',year:''});save();renderLists();};
  document.getElementById('cv-dir-btn').onclick=function(){rtl=!rtl;this.textContent=rtl?'English (LTR)':'عربي (RTL)';renderPreview();};
  document.getElementById('cv-sample').onclick=function(){state=JSON.parse(JSON.stringify(SAMPLE));save();syncForm();renderLists();renderPreview();};
  document.getElementById('cv-reset').onclick=function(){if(!confirm('امسح كل البيانات؟'))return;localStorage.removeItem(KEY);location.reload();};
  document.getElementById('cv-print').onclick=function(){
    var old=document.title;
    if(state.name)document.title=state.name+' - CV';
    window.print();
    setTimeout(function(){document.title=old;},500);
  };

  syncForm();renderLists();renderPreview();
})();
</script>
@endpush
@endsection
