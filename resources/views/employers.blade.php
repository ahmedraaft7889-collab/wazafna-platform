@extends('layouts.app', ['title' => 'انشر وظيفة في السعودية والخليج ومصر | باقات الشركات', 'description' => 'انشر وظايف شركتك على وظفنا ووصل لآلاف الباحثين عن عمل في السعودية والخليج ومصر. وظيفتين مجانًا كل شهر، وظهور في Google for Jobs ونشر تلقائي على السوشيال.'])
@push('head')
<style>
.plans{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}.plan{display:flex;flex-direction:column}.plan.hl{border:2px solid var(--blue)}
.plan .price{font-size:30px;font-weight:800}.plan ul{padding-right:18px;flex:1}.plan .btn{width:100%}
.why{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));margin:24px 0}
</style>
@endpush
@section('content')
<section class="hero">
  <div class="wrap">
    <h1>انشر وظيفتك ووصل لأفضل المرشحين في الخليج</h1>
    <p class="muted" style="font-size:18px">@if($jobs >= 50){{ number_format($jobs) }} وظيفة متاحة دلوقتي من {{ number_format($companies) }} شركة. @endif وظيفتين مجانًا كل شهر لأي شركة.</p>
    <a class="btn" href="{{ route('register', ['type' => 'company']) }}">سجّل شركتك مجانًا</a>
    @php($me = \App\Support\Viewer::user())@if($me)@if($me->isEmployer())<a class="btn ghost" href="{{ route('employer.dashboard') }}">لوحة شركتك</a>@endif @else<a class="btn ghost" href="{{ route('login') }}">عندي حساب</a>@endif
  </div>
</section>
<div class="why">
  <div class="card"><h3>Google for Jobs</h3><p class="muted">كل وظيفة بتتكتب بالشكل اللي جوجل بيفهمه، فبتظهر في نتايج الوظايف مباشرة.</p></div>
  <div class="card"><h3>نشر تلقائي</h3><p class="muted">وظيفتك بتتنشر لوحدها على تليجرام وفيسبوك وX ولينكد إن وقناة الواتساب.</p></div>
  <div class="card"><h3>تقديم مباشر</h3><p class="muted">المتقدم بيكلمك على طول بالواتساب أو الإيميل، من غير وسيط.</p></div>
</div>
<h2 id="prices">الباقات</h2>
<div class="plans">
  @foreach($plans as $p)
    <div class="card plan {{ $p->slug === 'pro' ? 'hl' : '' }}">
      <h3>{{ $p->name }} @if($p->slug === 'pro')<span class="tag">الأكثر طلبًا</span>@endif</h3>
      <div class="price">{{ $p->price ? number_format($p->price) : 'مجانًا' }}@if($p->price) <small class="muted" style="font-size:15px">ريال / {{ $p->period === 'year' ? 'سنة' : 'شهر' }}</small>@endif</div>
      @if($p->price_egp)<div class="muted small">لمصر: {{ number_format($p->price_egp) }} جنيه</div>@endif
      <ul>@foreach((array) $p->features as $f)<li>{{ $f }}</li>@endforeach</ul>
      <a class="btn {{ $p->price ? '' : 'ghost' }}" href="{{ route('register', ['type' => 'company', 'plan' => $p->slug]) }}">{{ $p->price ? 'ابدأ بالباقة دي' : 'ابدأ مجانًا' }}</a>
    </div>
  @endforeach
</div>
<p class="small muted">مصر: الدفع بتحويل على المحفظة أو إنستاباي. الخليج: الدفع أونلاين قريبًا، والباقة المجانية شغالة دلوقتي.</p>
@endsection
