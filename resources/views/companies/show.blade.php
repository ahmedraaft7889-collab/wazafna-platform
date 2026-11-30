@extends('layouts.app', [
  'title' => $company->seo_title ?: "وظائف {$company->name} ".now()->year,
  'description' => $company->seo_description ?: "كل وظائف {$company->name} المتاحة الآن ({$jobs->count()} وظيفة) ونبذة عن الشركة وطريقة التقديم.",
  'canonical' => $company->url(),
  'ogImage' => $company->logo,
  'schema' => $schema,
  'noindex' => $noindex ?? false,
])

@section('content')
<header class="card co-hero">
  <div class="co-cover" aria-hidden="true"></div>
  <div class="co-main">
    @include('partials.company-logo', ['c' => $company, 'cls' => ' xl'])
    <div class="co-t">
      <h1>{{ $company->name }}@if($company->verified)<span class="tag ok"><i class="ic i-check"></i>موثّقة</span>@endif</h1>
      <div class="meta">
        @if($company->country)<span><i class="ic i-pin"></i>{{ $company->country->name }}</span>@endif
        <span><i class="ic i-brief"></i>{{ $jobs->count() }} وظيفة متاحة</span>
        @if($company->website)<a href="{{ $company->website }}" rel="nofollow noopener" target="_blank"><i class="ic i-link"></i>الموقع الرسمي</a>@endif
      </div>
    </div>
    @if($jobs->isNotEmpty())<a class="btn lg" href="#jobs">شوف الوظايف ({{ $jobs->count() }})</a>@endif
  </div>
</header>

<div class="layout co-l">
  <div>
    @if($company->about)
      <section class="card"><h2 class="ch">عن {{ $company->name }}</h2><div class="prose">{!! \App\Support\Prose::clean(preg_replace('#^\s*<h[1-3][^>]*>\s*(نبذة\s+)?عن\s[^<]*</h[1-3]>#u', '', (string) $company->about), $company->name) !!}</div></section>
    @endif
    <section id="jobs" class="sec" style="margin-top:24px">
      <div class="sec-h"><h2>وظايف {{ $company->name }} المتاحة</h2></div>
      @forelse($jobs as $job)
        @if($loop->first)<div class="list">@endif
        @include('partials.job-card')
        @if($loop->last)</div>@endif
      @empty
        <div class="card empty"><i class="ic i-brief"></i><h3 style="margin:12px 0 4px">مفيش وظايف مفتوحة عند {{ $company->name }} دلوقتي</h3><p class="muted" style="margin:0 0 16px">فعّل تنبيه علشان يوصلك الجديد، أو شوف الوظايف المتاحة في شركات تانية.</p><a class="btn" href="{{ route('jobs.index') }}">اعرض أحدث الوظائف</a></div>
      @endforelse
    </section>
  </div>
  <aside class="side">
    <div class="card">
      <b class="side-h">معلومات الشركة</b>
      <dl class="info">
        @if($company->country)<div><dt>الدولة</dt><dd>{{ $company->country->name }}</dd></div>@endif
        @if($cities->isNotEmpty())<div><dt>بتوظف في</dt><dd>{{ $cities->take(4)->join('، ') }}</dd></div>@endif
        <div><dt>وظايف متاحة</dt><dd>{{ $jobs->count() }}</dd></div>
        <div><dt>التوثيق</dt><dd>{{ $company->verified ? 'شركة موثّقة' : 'لسه ماتوثّقتش' }}</dd></div>
        <div><dt>على وظفنا من</dt><dd>{{ $company->created_at?->locale('ar')->translatedFormat('F Y') }}</dd></div>
      </dl>
    </div>
    <div class="note"><i class="ic i-shield"></i><span>وظفنا مابيطلبش فلوس مقابل التوظيف. لو حد طلب منك فلوس باسم الشركة دي بلّغنا.</span></div>
    @if($similar->isNotEmpty())
      <div class="card"><b class="side-h">شركات تانية بتوظف</b><ul class="rank">
        @foreach($similar as $s)<li><a href="{{ $s->url() }}">@include('partials.company-logo', ['c' => $s, 'cls' => ' sm']){{ $s->name }}<small>{{ $s->jobs_count }}</small></a></li>@endforeach
      </ul></div>
    @endif
    @include('partials.ad', ['key' => 'company_side'])
  </aside>
</div>
@endsection
