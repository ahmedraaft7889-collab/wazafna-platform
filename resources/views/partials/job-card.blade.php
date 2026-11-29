<article class="card job">
  @if($job->company?->logo)
    <img src="{{ $job->company->logo }}" alt="{{ $job->company->name }}" width="48" height="48" loading="lazy" decoding="async">
  @else
    <div class="ph" aria-hidden="true"></div>
  @endif
  <div>
    <h3><a href="{{ $job->url() }}">{{ $job->title }}</a></h3>
    <div class="meta">
      @if($job->company)<span>{{ $job->company->name }}</span>@endif
      @if($job->placeLabel())<span>{{ $job->placeLabel() }}</span>@endif
      <span>{{ $job->typeLabel() }}</span>
      @if($job->salaryLabel())<span>{{ $job->salaryLabel() }}</span>@endif
      <time datetime="{{ $job->published_at?->toIso8601String() }}">{{ $job->published_at?->locale('ar')->diffForHumans() }}</time>
    </div>
    @if($job->featured || $job->urgent)
      <div style="margin-top:6px">
        @if($job->featured)<span class="tag feat">مميزة</span>@endif
        @if($job->urgent)<span class="tag hot">عاجل</span>@endif
      </div>
    @endif
  </div>
</article>
