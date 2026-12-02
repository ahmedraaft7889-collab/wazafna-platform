@extends('layouts.app', [
  'title' => $job->seo_title ?: \App\Support\Seo::shortTitle($job->title),
  'description' => $job->seo_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $job->description), 160),
  'canonical' => $job->url(),
  'noindex' => $job->isExpired(),
  'ogType' => 'article',
  'ogImage' => $job->image ?: $job->company?->logo,
  'schema' => $schema,
  'markdown' => route('jobs.md', [$job->placeSlug(), $job->pathSlug()]),
])

@php
  $apply = $job->apply_whatsapp ? 'https://wa.me/'.preg_replace('/\D/', '', $job->apply_whatsapp)
         : ($job->apply_url ?: ($job->apply_email ? 'mailto:'.$job->apply_email : null));
  $expired = $job->isExpired();
  $applyLabel = $job->apply_whatsapp || str_contains((string) $job->apply_url, 'wa.me') ? 'قدّم عبر واتساب' : 'قدّم الآن';
@endphp

@section('content')
@if(session('ok'))<p class="card ok-msg" role="status" style="margin-bottom:16px">{{ session('ok') }}</p>@endif
<div class="layout">
  <article>
    <div class="card">
      <div class="jhead">
        @if($job->company?->logo)
          <span class="logo-box"><img src="{{ $job->company->logo }}" alt="{{ $job->company->name }}" width="72" height="72" decoding="async" fetchpriority="high"></span>
        @else
          <span class="logo-box mono" aria-hidden="true">{{ mb_substr($job->company?->name ?: $job->title, 0, 1) }}</span>
        @endif
        <div style="min-width:0">
          <h1>{{ $job->title }}</h1>
          <div class="meta" style="margin-top:4px;font-size:15px">
            @if($job->company)<a href="{{ $job->company->url() }}"><i class="ic i-co"></i>{{ $job->company->name }}</a>@endif
            @if($job->company?->verified)<span class="tag ok"><i class="ic i-check" style="color:inherit"></i>موثّقة</span>@endif
            @if($job->placeLabel())<span><i class="ic i-pin"></i>{{ $job->placeLabel() }}</span>@endif
            <time datetime="{{ $job->published_at?->toIso8601String() }}"><i class="ic i-clock"></i>نُشرت {{ $job->published_at?->locale('ar')->diffForHumans() }}</time>
          </div>
          @if($job->featured || $job->isUrgent())
            <div class="tags" style="margin-top:10px">
              @if($job->featured)<span class="tag feat">مميزة</span>@endif
              @if($job->isUrgent())<span class="tag hot">عاجل</span>@endif
            </div>
          @endif
        </div>
      </div>

      @if($expired)
        <div class="note" style="margin-top:20px;background:var(--danger-bg);color:var(--danger)">الوظيفة دي انتهت. شوف الوظائف المشابهة تحت.</div>
      @endif

      <div class="facts">
        <div><i class="ic i-brief"></i><span><small>نوع الدوام</small><b>{{ $job->typeLabel() }}</b></span></div>
        @if($job->salaryLabel())<div><i class="ic i-cash"></i><span><small>الراتب</small><b>{{ $job->salaryLabel() }}</b></span></div>@endif
        @if($job->experience)<div><i class="ic i-award"></i><span><small>الخبرة</small><b>{{ $job->experience }}</b></span></div>@endif
        @if($job->category)<div><i class="ic i-layers"></i><span><small>التخصص</small><b><a href="{{ route('jobs.field', $job->category->slug) }}">{{ $job->category->name }}</a></b></span></div>@endif
        @if($job->expires_at)<div><i class="ic i-cal"></i><span><small>آخر موعد</small><b>{{ $job->expires_at->locale('ar')->translatedFormat('j F Y') }}</b></span></div>@endif
      </div>
      @if(!$expired)
        <div class="cta-row">
          @if($apply)<a class="btn line btn-sm-hide" href="#alert-box"><i class="ic i-bell"></i>نبّهني بوظائف زي دي</a>@endif
          <form method="post" action="{{ route('account.jobs.save', $job) }}" style="display:inline">
            @csrf
            <button type="submit" class="btn {{ ($isSaved ?? false) ? 'ghost' : 'line' }}"><i class="ic i-heart"></i>{{ ($isSaved ?? false) ? 'محفوظة ✓' : 'احفظ الوظيفة' }}</button>
          </form>
        </div>
      @endif
    </div>

    @include('partials.ad', ['key' => 'job_after_facts'])

    <div class="card" style="margin-top:16px" id="job-details">
      <h2 style="font-size:19px;margin-bottom:12px">تفاصيل الوظيفة</h2>
      <div class="prose">{!! \App\Support\Prose::clean($job->description, $job->title) !!}</div>

      @foreach(['tasks' => 'المهام', 'requirements' => 'الشروط', 'perks' => 'المزايا'] as $field => $label)
        @if(!empty($job->$field) && !str_contains((string) $job->description, $label))
          <div class="prose"><h2>{{ $label }}</h2><ul>@foreach($job->$field as $item)<li>{{ $item }}</li>@endforeach</ul></div>
        @endif
      @endforeach

      @if($apply && !$expired)
        <div class="apply-end" id="apply-end">
          <div><b>مهتم بالوظيفة؟</b><span>التقديم مجاني ومباشر مع صاحب الوظيفة.</span></div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
            <a class="btn apply lg" href="{{ $apply }}" rel="nofollow noopener" target="_blank">{{ $applyLabel }}</a>
            <form method="post" action="{{ route('account.jobs.apply', $job) }}" style="display:inline">
              @csrf
              <button type="submit" class="btn {{ ($isApplied ?? false) ? 'ghost' : 'line' }}">{{ ($isApplied ?? false) ? 'قدّمت عليها ✓' : 'علّم إني قدّمت' }}</button>
            </form>
          </div>
        </div>
      @endif

      @php $shareText = $job->title.($job->company ? ' | '.$job->company->name : ''); @endphp
      <div class="share-row">
        <button type="button" class="btn line share-native" data-title="{{ $shareText }}" data-url="{{ $job->url() }}" hidden><i class="ic i-share"></i>شارك الوظيفة</button>
        <span class="share-lbl"><i class="ic i-share"></i>شارك الوظيفة:</span>
        <a class="sh sh-wa" href="https://wa.me/?text={{ urlencode($shareText.' '.$job->url()) }}" target="_blank" rel="noopener">واتساب</a>
        <a class="sh sh-tg" href="https://t.me/share/url?url={{ urlencode($job->url()) }}&text={{ urlencode($shareText) }}" target="_blank" rel="noopener">تليجرام</a>
        <a class="sh sh-x" href="https://x.com/intent/post?text={{ urlencode($shareText) }}&url={{ urlencode($job->url()) }}" target="_blank" rel="noopener">X</a>
        <button type="button" class="sh sh-copy" data-url="{{ $job->url() }}">نسخ الرابط</button>
      </div>
      @include('partials.ad', ['key' => 'job_bottom'])
      <div class="note" style="margin-top:24px"><i class="ic i-shield"></i><span>وظفنا مابياخدش أي فلوس من الباحثين عن عمل. لو حد طلب منك فلوس مقابل الوظيفة، بلّغنا.</span></div>
    </div>
  </article>

  <aside class="side">
    @if($job->company)
      <div class="card">
        <div style="display:flex;gap:12px;align-items:center;margin-bottom:8px">
          @if($job->company->logo)<span class="logo-box" style="width:44px;height:44px"><img src="{{ $job->company->logo }}" alt="شعار {{ $job->company->name }}" width="44" height="44" loading="lazy" decoding="async"></span>@else<span class="logo-box mono" style="width:44px;height:44px;font-size:18px" aria-hidden="true">{{ mb_substr($job->company->name, 0, 1) }}</span>@endif
          <h3 style="font-size:17px"><a href="{{ $job->company->url() }}" style="color:var(--ink)">{{ $job->company->name }}</a></h3>
        </div>
        @if($job->company->about)<p class="small muted" style="margin:0 0 10px">{{ \Illuminate\Support\Str::limit(strip_tags((string) $job->company->about), 140) }}</p>@endif
        <a class="more small" href="{{ $job->company->url() }}">كل وظائف {{ $job->company->name }}<i class="ic i-back"></i></a>
      </div>
    @endif
    @include('partials.ad', ['key' => 'job_sidebar'])
  </aside>
</div>

<div class="sec">
@include('partials.alert-box', ['alertFor' => [
  'category_id' => $job->category_id, 'location_id' => $job->location_id, 'country_id' => $job->country_id,
  'label' => 'وظائف'.($job->category ? ' '.$job->category->name : '').(($job->location ?? $job->country) ? ' في '.($job->location?->name ?? $job->country->name) : ' زي دي'),
]])
</div>

@if($similar->isNotEmpty())
<section class="sec">
  <div class="sec-h"><h2>وظائف مشابهة</h2></div>
  <div class="grid g2">@foreach($similar as $s) @include('partials.job-card', ['job' => $s]) @endforeach</div>
</section>
@endif

@push('bottom')
<script>(function(){var n=document.querySelector('.share-native');if(n&&navigator.share){n.hidden=false;document.querySelector('.share-row').classList.add('has-native');n.onclick=function(){navigator.share({title:n.dataset.title,text:n.dataset.title,url:n.dataset.url}).catch(function(){});};}
var c=document.querySelector('.sh-copy');if(c)c.onclick=function(){var u=c.dataset.url,done=function(){c.textContent='اتنسخ ✓';setTimeout(function(){c.textContent='نسخ الرابط';},2000);};if(navigator.clipboard)navigator.clipboard.writeText(u).then(done);else{var t=document.createElement('textarea');t.value=u;document.body.appendChild(t);t.select();document.execCommand('copy');t.remove();done();}};})();</script>
@endpush
@endsection
