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

  var wrap=document.querySelector('.cv-wrap'),peek=document.getElementById('cv-peek');
  peek.onclick=function(){
    var on=wrap.classList.toggle('peek');
    peek.textContent=on?'إخفاء المعاينة والرجوع للفورم':'معاينة السيرة';
    peek.setAttribute('aria-expanded',on?'true':'false');
    if(on)document.getElementById('cv-stage').scrollIntoView({behavior:'smooth',block:'start'});
  };

  syncForm();renderLists();renderPreview();
})();
