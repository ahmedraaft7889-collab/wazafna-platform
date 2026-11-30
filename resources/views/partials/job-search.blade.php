{{-- البحث: الوظيفة + الدولة + المدينة. $sel = ['q' => , 'country' => slug, 'city' => slug] --}}
@php($sel = ($sel ?? []) + ['q' => request('q'), 'country' => request('country'), 'city' => request('city')])
<form class="hsearch{{ !empty($light) ? ' in' : '' }}" action="{{ route('jobs.index') }}" method="get" role="search">
  <div class="f"><label for="q">الوظيفة</label><span><i class="ic i-search"></i><input id="q" name="q" type="search" value="{{ $sel['q'] }}" placeholder="المسمى الوظيفي أو الشركة" autocomplete="off" enterkeyhint="search"></span></div>
  <div class="f"><label for="s-country">الدولة</label><span><i class="ic i-globe"></i><select id="s-country" name="country">
    <option value="">كل الدول</option>
    @foreach(\App\Support\Places::forSearch() as $c)<option value="{{ $c['slug'] }}" @selected($sel['country'] === $c['slug'])>{{ $c['name'] }}</option>@endforeach
  </select></span></div>
  <div class="f"><label for="s-city">المدينة</label><span><i class="ic i-pin"></i><select id="s-city" name="city">
    <option value="">كل المدن</option>
    @foreach(\App\Support\Places::forSearch() as $c)@if($c['cities'])<optgroup label="{{ $c['name'] }}" data-c="{{ $c['slug'] }}">@foreach($c['cities'] as $l)<option value="{{ $l['slug'] }}" @selected($sel['city'] === $l['slug'])>{{ $l['name'] }}</option>@endforeach</optgroup>@endif @endforeach
  </select></span></div>
  <button class="btn lg" type="submit">ابحث</button>
</form>
<script>(()=>{const f=document.currentScript.previousElementSibling,c=f.country,y=f.city,p=y.options[0],g=[...y.querySelectorAll('optgroup')];
const u=()=>{const v=c.value,k=y.value;y.replaceChildren(p,...g.filter(x=>!v||x.dataset.c===v));y.value=[...y.options].some(o=>o.value===k)?k:''};
c.addEventListener('change',u);y.addEventListener('change',()=>{const x=y.selectedOptions[0]?.parentElement;if(x&&x.dataset.c&&c.value!==x.dataset.c){c.value=x.dataset.c;u()}});u()})()</script>
