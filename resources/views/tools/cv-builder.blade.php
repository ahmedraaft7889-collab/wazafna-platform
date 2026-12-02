@extends('layouts.app', [
  'title' => 'منشئ السيرة الذاتية مجانًا (ATS) | تصميم CV احترافي PDF',
  'description' => 'أنشئ سيرتك الذاتية بالعربي أو الإنجليزي مجانًا وبدون تسجيل، متوافقة مع أنظمة ATS وجاهزة للتحميل كملف PDF فورًا على وظفنا.',
  'canonical' => route('tools.cv'),
  'schema' => $schema,
])

@push('head')
<style>
.cv-wrap{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);gap:20px;align-items:start;margin-top:16px}
.cv-sheet{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:28px 32px;box-shadow:var(--sh-sm);color:#0B1220;font-size:14px;line-height:1.65}
.cv-sheet h2{font-size:24px;margin:0 0 2px;color:#0F244E}
.cv-role{font-size:15px;color:#105DC7;font-weight:600;margin-bottom:8px}
.cv-meta{display:flex;flex-wrap:wrap;gap:12px;font-size:13px;color:#475569;padding-bottom:12px;border-bottom:2px solid #0F244E;margin-bottom:14px}
.cv-sec{margin-top:14px}
.cv-sec h3{font-size:14px;text-transform:uppercase;color:#0F244E;border-bottom:1px solid #CBD5E1;padding-bottom:3px;margin:0 0 8px}
.cv-item{margin-bottom:10px}.cv-item-h{display:flex;justify-content:space-between;gap:8px;font-weight:700}.cv-item-h small{font-weight:400;color:#475569}
.cv-sub{color:#334155;font-size:13px}.cv-rep{border:1px dashed var(--line);border-radius:10px;padding:12px;margin-top:10px;background:#FAFCFF}
.cv-rep-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
@media(max-width:960px){.cv-wrap{grid-template-columns:1fr}}
@media print{
  header.top,footer,.tabbar,.fab,.crumbs,.band-h,.cv-form,.cv-faq,.no-print{display:none!important}
  body,main,#content,.wrap,.cv-wrap{margin:0!important;padding:0!important;background:#fff!important;display:block!important;max-width:none!important}
  .cv-sheet{border:0!important;box-shadow:none!important;padding:0!important;border-radius:0!important}
}
</style>
@endpush

@section('content')
<section class="band-h">
  <div>
    <h1>منشئ السيرة الذاتية مجانًا (ATS)</h1>
    <p>اكتب بياناتك وشوف المعاينة لايف، وحمّل سيرتك الذاتية PDF متوافقة مع أنظمة الشركات مجانًا وبدون تسجيل.</p>
  </div>
</section>

<div class="cv-wrap">
  <div class="card form cv-form">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px">
      <h2 style="margin:0;font-size:18px">بيانات السيرة الذاتية</h2>
      <div style="display:flex;gap:6px">
        <button type="button" class="btn line" id="cv-dir-btn" style="min-height:36px;padding:6px 12px;font-size:13px">تحويل للإنجليزية (LTR)</button>
        <button type="button" class="btn line" id="cv-reset" style="min-height:36px;padding:6px 12px;font-size:13px">مسح</button>
      </div>
    </div>

    <div class="grid g2">
      <div><label for="cv-name">الاسم بالكامل</label><input id="cv-name" data-cv="name" placeholder="أحمد محمد علي"></div>
      <div><label for="cv-title">المسمى الوظيفي</label><input id="cv-title" data-cv="title" placeholder="محاسب مالي / مطور برمجيات"></div>
      <div><label for="cv-email">البريد الإلكتروني</label><input id="cv-email" data-cv="email" type="email" dir="ltr" placeholder="name@example.com"></div>
      <div><label for="cv-phone">رقم الهاتف / واتساب</label><input id="cv-phone" data-cv="phone" dir="ltr" placeholder="+966 50 000 0000"></div>
      <div><label for="cv-city">المدينة والدولة</label><input id="cv-city" data-cv="city" placeholder="الرياض، السعودية"></div>
      <div><label for="cv-link">رابط LinkedIn أو أعمالك (اختياري)</label><input id="cv-link" data-cv="link" dir="ltr" placeholder="linkedin.com/in/username"></div>
    </div>

    <label for="cv-summary">الملخص المهني</label>
    <textarea id="cv-summary" data-cv="summary" rows="3" placeholder="نبذة مختصرة عن خبرتك وإنجازاتك في 3 سطور..."></textarea>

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

    <label for="cv-skills">المهارات (افصل بينها بفاصلة)</label>
    <input id="cv-skills" data-cv="skills" placeholder="Excel، المحاسبة المالية، SAP، إعداد التقارير، العمل الجماعي">

    <label for="cv-langs">اللغات</label>
    <input id="cv-langs" data-cv="langs" placeholder="العربية (اللغة الأم)، الإنجليزية (جيد جدًا)">

    <div class="cta-row" style="margin-top:20px">
      <button type="button" class="btn lg" id="cv-print">تحميل / حفظ كملف PDF</button>
    </div>
    <p class="small muted" style="margin-top:8px">نصيحة: عند نافذة الطباعة اختار <b>Save as PDF / حفظ كـ PDF</b> وشيل علامة «Headers and footers» علشان يطلع ملف احترافي نضيف.</p>
  </div>

  <div>
    <div class="cv-sheet" id="cv-sheet" dir="rtl">
      <h2 id="p-name">اسمك الكامل</h2>
      <div class="cv-role" id="p-title">المسمى الوظيفي</div>
      <div class="cv-meta" id="p-meta"></div>
      <div class="cv-sec" id="p-sum-sec"><h3 data-lbl="summary">الملخص المهني</h3><p id="p-summary" style="margin:0"></p></div>
      <div class="cv-sec" id="p-exp-sec"><h3 data-lbl="exp">الخبرات العملية</h3><div id="p-exp"></div></div>
      <div class="cv-sec" id="p-edu-sec"><h3 data-lbl="edu">التعليم والمؤهلات</h3><div id="p-edu"></div></div>
      <div class="cv-sec" id="p-skills-sec"><h3 data-lbl="skills">المهارات</h3><p id="p-skills" style="margin:0"></p></div>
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
  var KEY='wazafna_cv_v1', rtl=true;
  var L={
    ar:{summary:'الملخص المهني',exp:'الخبرات العملية',edu:'التعليم والمؤهلات',skills:'المهارات',langs:'اللغات',name:'اسمك الكامل',title:'المسمى الوظيفي'},
    en:{summary:'Professional Summary',exp:'Work Experience',edu:'Education',skills:'Skills',langs:'Languages',name:'Your Full Name',title:'Job Title'}
  };
  var state={name:'',title:'',email:'',phone:'',city:'',link:'',summary:'',skills:'',langs:'',
    exp:[{role:'',company:'',period:'',desc:''}],edu:[{degree:'',school:'',year:''}]};
  try{var saved=JSON.parse(localStorage.getItem(KEY)||'null');if(saved&&saved.exp)state=saved;}catch(e){}

  function esc(s){return String(s||'').replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  function save(){try{localStorage.setItem(KEY,JSON.stringify(state));}catch(e){}}

  function renderLists(){
    var el=document.getElementById('exp-list');el.innerHTML='';
    state.exp.forEach(function(it,i){
      var d=document.createElement('div');d.className='cv-rep';
      d.innerHTML='<div class="cv-rep-h"><b>خبرة #'+(i+1)+'</b>'+(state.exp.length>1?'<button type="button" class="btn line" data-del-exp="'+i+'" style="min-height:28px;padding:2px 8px;font-size:12px">حذف</button>':'')+'</div>'
        +'<div class="grid g2"><div><label>المسمى</label><input data-exp="'+i+':role" value="'+esc(it.role)+'" placeholder="محاسب"></div>'
        +'<div><label>الشركة</label><input data-exp="'+i+':company" value="'+esc(it.company)+'" placeholder="اسم الشركة"></div></div>'
        +'<label>الفترة</label><input data-exp="'+i+':period" value="'+esc(it.period)+'" placeholder="2022 - الآن">'
        +'<label>أبرز المهام والإنجازات</label><textarea data-exp="'+i+':desc" rows="2" placeholder="إعداد القوائم المالية ومراجعة الحسابات...">'+esc(it.desc)+'</textarea>';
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
      return '<div class="cv-item"><div class="cv-item-h"><span>'+esc(x.role)+(x.company?' — '+esc(x.company):'')+'</span><small>'+esc(x.period)+'</small></div>'
        +(x.desc?'<div class="cv-sub">'+esc(x.desc).replace(/\n/g,'<br>')+'</div>':'')+'</div>';
    }).join('');

    var edus=state.edu.filter(function(x){return x.degree||x.school;});
    document.getElementById('p-edu-sec').hidden=!edus.length;
    document.getElementById('p-edu').innerHTML=edus.map(function(x){
      return '<div class="cv-item"><div class="cv-item-h"><span>'+esc(x.degree)+(x.school?' — '+esc(x.school):'')+'</span><small>'+esc(x.year)+'</small></div></div>';
    }).join('');

    document.getElementById('p-skills-sec').hidden=!state.skills;
    document.getElementById('p-skills').textContent=state.skills;
    document.getElementById('p-langs-sec').hidden=!state.langs;
    document.getElementById('p-langs').textContent=state.langs;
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
    el.value=state[el.dataset.cv]||'';
    el.oninput=function(){state[el.dataset.cv]=el.value;save();renderPreview();};
  });
  document.getElementById('add-exp').onclick=function(){state.exp.push({role:'',company:'',period:'',desc:''});save();renderLists();};
  document.getElementById('add-edu').onclick=function(){state.edu.push({degree:'',school:'',year:''});save();renderLists();};
  document.getElementById('cv-dir-btn').onclick=function(){rtl=!rtl;this.textContent=rtl?'تحويل للإنجليزية (LTR)':'تحويل للعربية (RTL)';renderPreview();};
  document.getElementById('cv-reset').onclick=function(){if(!confirm('امسح كل البيانات؟'))return;localStorage.removeItem(KEY);location.reload();};
  document.getElementById('cv-print').onclick=function(){window.print();};

  renderLists();renderPreview();
})();
</script>
@endpush
@endsection
