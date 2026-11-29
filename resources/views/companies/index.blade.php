@extends('layouts.app', ['title' => 'الشركات اللي بتوظف في السعودية والخليج ومصر', 'description' => 'صفحات الشركات على وظفنا: كل شركة بوظائفها المفتوحة ونبذة عنها.', 'canonical' => route('companies.index'), 'noindex' => $companies->currentPage() > 1])

@section('content')
<h1>الشركات</h1>
<div class="grid g4">
  @foreach($companies as $company)
    <a class="pill" href="{{ $company->url() }}">{{ $company->name }} <small>({{ $company->jobs_count }} وظيفة)</small></a>
  @endforeach
</div>
@if($companies->hasPages())
  <nav class="pager">
    @if($companies->previousPageUrl())<a href="{{ $companies->previousPageUrl() }}" rel="prev">السابق</a>@endif
    @if($companies->nextPageUrl())<a href="{{ $companies->nextPageUrl() }}" rel="next">التالي</a>@endif
  </nav>
@endif
@endsection
