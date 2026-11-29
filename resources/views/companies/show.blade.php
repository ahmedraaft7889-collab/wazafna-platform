@extends('layouts.app', [
  'title' => $company->seo_title ?: "وظائف {$company->name} ".now()->year,
  'description' => $company->seo_description ?: "كل وظائف {$company->name} المتاحة الآن ({$jobs->count()} وظيفة) ونبذة عن الشركة وطريقة التقديم.",
  'canonical' => $company->url(),
  'ogImage' => $company->logo,
  'schema' => $schema,
])

@section('content')
<div class="card" style="display:flex;gap:16px;align-items:center;margin-bottom:18px">
  @if($company->logo)<img src="{{ $company->logo }}" alt="{{ $company->name }}" width="72" height="72" style="border-radius:12px;object-fit:contain">@endif
  <div>
    <h1 style="margin:0">وظائف {{ $company->name }}</h1>
    <div class="meta">
      @if($company->verified)<span class="tag">موثّقة</span>@endif
      <span>{{ $jobs->count() }} وظيفة متاحة</span>
      @if($company->website)<a href="{{ $company->website }}" rel="nofollow noopener" target="_blank">الموقع الرسمي</a>@endif
    </div>
  </div>
</div>

@if($company->about)<div class="prose">{!! $company->about !!}</div>@endif

<h2>الوظائف المتاحة</h2>
@forelse($jobs as $job)
  <div style="margin-bottom:12px">@include('partials.job-card')</div>
@empty
  <div class="card">مفيش وظائف مفتوحة عند {{ $company->name }} دلوقتي. شوف <a href="{{ route('jobs.index') }}">أحدث الوظائف</a>.</div>
@endforelse
@endsection
