@extends('layouts.app', [
  'title' => $job->seo_title ?: $job->title,
  'description' => $job->seo_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $job->description), 160),
  'canonical' => $job->url(),
  'noindex' => $job->isExpired(),
  'ogType' => 'article',
  'ogImage' => $job->image ?: $job->company?->logo,
  'schema' => $schema,
])

@php
  $apply = $job->apply_whatsapp ? 'https://wa.me/'.preg_replace('/\D/', '', $job->apply_whatsapp)
         : ($job->apply_url ?: ($job->apply_email ? 'mailto:'.$job->apply_email : null));
  $expired = $job->isExpired();
  $applyLabel = $job->apply_whatsapp || str_contains((string) $job->apply_url, 'wa.me') ? 'قدّم عبر واتساب' : 'قدّم الآن';
@endphp

@section('content')
<div class="layout">
  <article>
    <h1>{{ $job->title }}</h1>
    <div class="meta" style="font-size:15px">
      @if($job->company)<a href="{{ $job->company->url() }}">{{ $job->company->name }}</a>@endif
      @if($job->company?->verified)<span class="tag">موثّقة</span>@endif
      @if($job->placeLabel())<span>{{ $job->placeLabel() }}</span>@endif
      <time datetime="{{ $job->published_at?->toIso8601String() }}">نُشرت {{ $job->published_at?->locale('ar')->diffForHumans() }}</time>
    </div>

    @if($job->isExpired())
      <div class="card" style="margin-top:14px;border-color:#fecaca;background:#fef2f2">الوظيفة دي انتهت. شوف الوظائف المشابهة تحت.</div>
    @endif

    <div class="facts">
      <div><small>نوع الدوام</small><b>{{ $job->typeLabel() }}</b></div>
      @if($job->salaryLabel())<div><small>الراتب</small><b>{{ $job->salaryLabel() }}</b></div>@endif
      @if($job->experience)<div><small>الخبرة</small><b>{{ $job->experience }}</b></div>@endif
      @if($job->category)<div><small>التخصص</small><b><a href="{{ route('jobs.field', $job->category->slug) }}">{{ $job->category->name }}</a></b></div>@endif
      @if($job->validThrough())<div><small>آخر موعد</small><b>{{ $job->validThrough()->locale('ar')->translatedFormat('j F Y') }}</b></div>@endif
    </div>

    @if($apply && !$job->isExpired())
      <p><a class="btn green" href="{{ $apply }}" rel="nofollow noopener" target="_blank">{{ $applyLabel }}</a></p>
    @endif

    @include('partials.ad', ['key' => 'job_after_facts'])

    <div class="prose">{!! $job->description !!}</div>

    @foreach(['tasks' => 'المهام', 'requirements' => 'الشروط', 'perks' => 'المزايا'] as $field => $label)
      @if(!empty($job->$field) && !str_contains((string) $job->description, $label))
        <h2>{{ $label }}</h2><ul class="prose">@foreach($job->$field as $item)<li>{{ $item }}</li>@endforeach</ul>
      @endif
    @endforeach

    <p class="small muted" style="margin-top:24px">وظفنا مابياخدش أي فلوس من الباحثين عن عمل. لو حد طلب منك فلوس مقابل الوظيفة، بلّغنا.</p>
  </article>

  <aside>
    @if($job->company)
      <div class="card" style="margin-bottom:14px">
        <h3><a href="{{ $job->company->url() }}">{{ $job->company->name }}</a></h3>
        <p class="small muted">{{ \Illuminate\Support\Str::limit(strip_tags((string) $job->company->about), 140) }}</p>
        <a class="small" href="{{ $job->company->url() }}">كل وظائف {{ $job->company->name }}</a>
      </div>
    @endif
    @include('partials.ad', ['key' => 'job_sidebar'])
  </aside>
</div>

@include('partials.alert-box', ['alertFor' => [
  'category_id' => $job->category_id, 'location_id' => $job->location_id, 'country_id' => $job->country_id,
  'label' => 'وظائف'.($job->category ? ' '.$job->category->name : '').(($job->location ?? $job->country) ? ' في '.($job->location?->name ?? $job->country->name) : ' زي دي'),
]])

@if($similar->isNotEmpty())
  <h2>وظائف مشابهة</h2>
  <div class="grid g2">@foreach($similar as $s) @include('partials.job-card', ['job' => $s]) @endforeach</div>
@endif

@if($apply && !$expired)
  @push('bottom')
    <div class="apply-bar"><a class="btn green" href="{{ $apply }}" rel="nofollow noopener" target="_blank">{{ $applyLabel }}</a></div>
  @endpush
@endif
@endsection
