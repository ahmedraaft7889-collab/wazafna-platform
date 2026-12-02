<article class="card job{{ $job->featured ? ' feat' : '' }}">
@if($job->company?->logo)<span class="logo-box"><img src="{{ $job->company->logo }}" alt="شعار {{ $job->company->name }}" width="52" height="52" loading="lazy" decoding="async"></span>@else<span class="logo-box mono" aria-hidden="true">{{ mb_substr($job->company?->name ?: $job->title, 0, 1) }}</span>@endif
<div class="job-b">
<h3><a href="{{ $job->url() }}">{{ $job->title }}</a></h3>
@if($job->company)<div class="co">{{ $job->company->name }}@if($job->company->verified)<i class="ic i-check" role="img" aria-label="شركة موثّقة"></i>@endif</div>@endif
<div class="meta">@if($job->placeLabel())<span><i class="ic i-pin"></i>{{ $job->placeLabel() }}</span>@endif<span><i class="ic i-brief"></i>{{ $job->typeLabel() }}</span>@if($job->salaryLabel())<span class="sal"><i class="ic i-cash"></i>{{ $job->salaryLabel() }}</span>@endif</div>
<div class="job-f"><span class="tags">@if($job->published_at?->gt(now()->subHours(48)))<span class="tag new">جديدة</span>@endif @if($job->featured)<span class="tag feat">مميزة</span>@endif @if($job->isUrgent())<span class="tag hot">عاجل</span>@endif @if(! $job->isExpired() && $job->expires_at?->lte(now()->addDays(3)))<span class="tag hot">قربت تنتهي</span>@endif @if($job->category)<span class="tag">{{ $job->category->name }}</span>@endif</span><time datetime="{{ $job->published_at?->toIso8601String() }}">{{ $job->published_at?->locale('ar')->diffForHumans() }}</time></div>
</div>
</article>
