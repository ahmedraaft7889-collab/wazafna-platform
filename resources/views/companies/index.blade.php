@extends('layouts.app', ['title' => 'الشركات اللي بتوظف في السعودية والخليج ومصر', 'description' => 'صفحات الشركات على وظفنا: كل شركة بوظائفها المفتوحة ونبذة عنها.', 'canonical' => route('companies.index'), 'noindex' => $companies->currentPage() > 1 || $q !== '' || $hiring])

@section('content')
<section class="band-h">
  <div>
    <h1>الشركات اللي بتوظف على وظفنا</h1>
    <p>{{ number_format($total) }} شركة، منها {{ number_format($hiringCount) }} بتوظف دلوقتي. اعرف عن الشركة قبل ما تقدّم.</p>
  </div>
  <form class="search" action="{{ route('companies.index') }}" method="get" role="search">
    <i class="ic i-search"></i>
    <label for="cq" class="sr">ابحث عن شركة</label>
    <input id="cq" name="q" type="search" value="{{ $q }}" placeholder="اسم الشركة" autocomplete="off">
    @if($hiring)<input type="hidden" name="show" value="hiring">@endif
    <button class="btn" type="submit">ابحث</button>
  </form>
</section>

<nav class="seg" aria-label="عرض الشركات">
  <a href="{{ route('companies.index', array_filter(['q' => $q])) }}" @unless($hiring) aria-current="page" @endunless>كل الشركات</a>
  <a href="{{ route('companies.index', array_filter(['q' => $q, 'show' => 'hiring'])) }}" @if($hiring) aria-current="page" @endif>بتوظف دلوقتي ({{ $hiringCount }})</a>
</nav>

@if($companies->isEmpty())
  <div class="card empty"><i class="ic i-search"></i><h2 style="font-size:19px;margin:12px 0 4px">مفيش شركة بالاسم ده</h2><p class="muted" style="margin:0 0 16px">جرّب جزء من الاسم، أو شوف كل الشركات.</p><a class="btn" href="{{ route('companies.index') }}">اعرض كل الشركات</a></div>
@else
  <div class="grid g3">
    @foreach($companies as $company)
      <a class="card cobox" href="{{ $company->url() }}">
        <div class="cobox-t">@include('partials.company-logo', ['c' => $company])
          <div><h2>{{ $company->name }}@if($company->verified)<i class="ic i-check" role="img" aria-label="شركة موثّقة"></i>@endif</h2>
          @if($company->country)<span class="muted small"><i class="ic i-pin"></i>{{ $company->country->name }}</span>@endif</div>
        </div>
        @if($company->about)<p>{{ \Illuminate\Support\Str::limit(trim(strip_tags($company->about)), 110) }}</p>@endif
        <div class="cobox-f">@if($company->jobs_count)<span class="tag ok">{{ $company->jobs_count }} وظيفة متاحة</span>@else<span class="tag mute">مفيش وظايف دلوقتي</span>@endif<span class="go">صفحة الشركة<i class="ic i-back"></i></span></div>
      </a>
    @endforeach
  </div>
  @if($companies->hasPages())
    <nav class="pager" aria-label="الصفحات">
      @if($companies->previousPageUrl())<a href="{{ $companies->previousPageUrl() }}" rel="prev">الصفحة السابقة</a>@endif
      <span>صفحة {{ $companies->currentPage() }} من {{ $companies->lastPage() }}</span>
      @if($companies->nextPageUrl())<a href="{{ $companies->nextPageUrl() }}" rel="next">الصفحة التالية</a>@endif
    </nav>
  @endif
@endif

<section class="sec band">
  <div><b>شركتك بتدوّر على موظفين؟</b><p>سجّل شركتك مجانًا وانشر أول وظيفة في دقايق.</p></div>
  <div class="band-a"><a class="btn" href="{{ route('register', ['type' => 'company']) }}">سجّل شركتك</a><a class="btn line" href="{{ route('employers') }}">الباقات والأسعار</a></div>
</section>
@endsection
