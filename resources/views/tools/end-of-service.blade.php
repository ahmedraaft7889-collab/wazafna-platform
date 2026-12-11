@extends('layouts.app', [
  'title' => 'حاسبة مكافأة نهاية الخدمة (السعودية والإمارات ومصر)',
  'description' => 'احسب مكافأة نهاية الخدمة بدقة وفق نظام العمل السعودي والإماراتي والمصري عند انتهاء العقد أو الاستقالة، مع تفاصيل الحساب خطوة بخطوة.',
  'canonical' => route('tools.eos'),
  'schema' => $schema,
])

@section('content')
<section class="band-h">
  <div>
    <h1>حاسبة مكافأة نهاية الخدمة</h1>
    <p>احسب مستحقاتك بدقة وفق قانون العمل في السعودية والإمارات ومصر (انتهاء عقد أو استقالة).</p>
  </div>
</section>

<div class="layout" style="margin-top:16px">
  <div class="card form">
    <h2 style="margin-top:0">بيانات الخدمة والراتب</h2>
    <div class="grid g2">
      <div>
        <label for="eos-country">الدولة / نظام العمل</label>
        <select id="eos-country">
          <option value="SA">السعودية (نظام العمل السعودي)</option>
          <option value="AE">الإمارات (قانون العمل الإماراتي)</option>
          <option value="EG">مصر (قانون العمل المصري)</option>
        </select>
      </div>
      <div>
        <label for="eos-reason">سبب انتهاء الخدمة</label>
        <select id="eos-reason">
          <option value="end">انتهاء العقد / إنهاء من صاحب العمل</option>
          <option value="resign">استقالة</option>
        </select>
      </div>
      <div>
        <label for="eos-salary" id="eos-sal-label">الأجر الأخير (ريال)</label>
        <input id="eos-salary" type="number" min="0" step="50" value="6000" dir="ltr" aria-describedby="eos-sal-hint">
        <div class="small muted" id="eos-sal-hint" style="margin-top:4px">آخر أجر شهري كامل (الأساسي + البدلات الثابتة زي السكن والمواصلات).</div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div><label for="eos-years">السنوات</label><input id="eos-years" type="number" min="0" max="60" value="4" dir="ltr"></div>
        <div><label for="eos-months">الشهور (0–11)</label><input id="eos-months" type="number" min="0" max="11" value="6" dir="ltr"></div>
      </div>
    </div>

    <div class="card" style="margin-top:20px;background:var(--brand-50);border-color:#C7DCFA">
      <div class="small muted">إجمالي مكافأة نهاية الخدمة المستحقة:</div>
      <div style="font-size:32px;font-weight:700;color:var(--navy);margin:4px 0" id="eos-total">—</div>
      <div class="small" id="eos-details" style="color:var(--body)"></div>
    </div>
  </div>

  <aside class="side">
    <div class="card">
      <h3 style="margin-top:0">إزاي بتتحسب؟</h3>
      <ul class="small muted" style="padding-inline-start:18px;margin:0;line-height:1.8">
        <li><b>السعودية (المادة 84/85):</b> نصف شهر عن كل سنة من أول 5 سنوات، وشهر كامل عن كل سنة بعد كده. في الاستقالة: ثلث (2–5 سنوات)، ثلثين (5–10 سنوات)، كاملة (10+ سنوات).</li>
        <li><b>الإمارات:</b> 21 يوم من الراتب الأساسي عن أول 5 سنوات، و30 يوم عن كل سنة بعد كده (بحد أقصى أجر سنتين).</li>
        <li><b>مصر:</b> نصف شهر عن أول 5 سنوات، وشهر كامل عن كل سنة تالية.</li>
      </ul>
    </div>
  </aside>
</div>

<section class="card sec">
  <h2>أسئلة شائعة عن مكافأة نهاية الخدمة</h2>
  @foreach($faq as $q)
    <h3 style="font-size:16px;margin:14px 0 4px">{{ $q['q'] }}</h3>
    <p class="muted" style="margin:0">{{ $q['a'] }}</p>
  @endforeach
  <div class="cta-row" style="margin-top:20px">
    <a class="btn" href="{{ route('jobs.index') }}">تصفّح أحدث الوظائف</a>
    <a class="btn line" href="{{ route('tools.cv') }}">أنشئ سيرتك الذاتية مجانًا</a>
  </div>
</section>

@push('bottom')
<script>
(function(){
  var C={SA:'ريال',AE:'درهم',EG:'جنيه'};
  var L={SA:'الأجر الأخير (ريال)',AE:'الراتب الأساسي من غير بدلات (درهم)',EG:'الأجر الشهري (جنيه)'};
  var H={SA:'آخر أجر شهري كامل (الأساسي + البدلات الثابتة زي السكن والمواصلات).',
         AE:'في الإمارات المكافأة بتتحسب على الراتب الأساسي بس، من غير السكن والمواصلات وأي بدلات.',
         EG:'الأجر الشهري الشامل اللي بتقبضه.'};
  var $c=document.getElementById('eos-country'),$r=document.getElementById('eos-reason'),
      $s=document.getElementById('eos-salary'),$y=document.getElementById('eos-years'),$m=document.getElementById('eos-months');

  // 12 شهر أو أكتر بتتحول لسنين كاملة في الخانات نفسها، عشان اللي مكتوب يطابق اللي بيتحسب.
  function normMonths(){
    var m=Math.floor(+$m.value||0);
    if(m>=12){
      $y.value=Math.max(0,Math.floor(+$y.value||0))+Math.floor(m/12);
      $m.value=m%12;
    }else if(m<0){$m.value=0;}
  }
  function calc(){
    normMonths();
    var c=$c.value,r=$r.value,sal=Math.max(0,+$s.value||0),yrs=Math.max(0,+$y.value||0)+(Math.max(0,Math.min(11,+$m.value||0))/12);
    document.getElementById('eos-sal-label').textContent=L[c];
    document.getElementById('eos-sal-hint').textContent=H[c];
    var total=0,note='';
    if(c==='AE'){
      var first=Math.min(yrs,5)*(sal/30)*21;
      var rest=Math.max(0,yrs-5)*sal;
      total=Math.min(sal*24,first+rest);
      note='21 يوم/سنة لأول 5 سنوات + 30 يوم/سنة لما بعدها (الحد الأقصى أجر سنتين).';
    }else{
      var base=(Math.min(yrs,5)*(sal*0.5))+(Math.max(0,yrs-5)*sal);
      var factor=1;
      if(c==='SA'&&r==='resign'){
        if(yrs<2)factor=0;
        else if(yrs<5)factor=1/3;
        else if(yrs<10)factor=2/3;
        else factor=1;
        note='نسبة الاستحقاق عند الاستقالة في السعودية: '+(factor===0?'0% (أقل من سنتين)':factor===1?'100%':Math.round(factor*100)+'%')+'.';
      }else{
        note='نصف شهر عن أول 5 سنوات + شهر كامل عن كل سنة تالية (بنسبة المدة).';
      }
      total=base*factor;
    }
    document.getElementById('eos-total').textContent=Math.round(total).toLocaleString('en-US')+' '+C[c];
    document.getElementById('eos-details').textContent=note;
  }
  [$c,$r,$s,$y,$m].forEach(function(el){el.oninput=calc;el.onchange=calc;});
  calc();
})();
</script>
@endpush
@endsection
