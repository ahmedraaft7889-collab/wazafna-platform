@extends('admin.layout', ['title' => 'الرئيسية'])
@php
  $now = now('Asia/Riyadh');
  $hi = $now->hour < 12 ? 'صباح الخير' : 'مساء الخير';
  $max = max(1, $chart->max('n'));
  $t = fn ($d) => $d?->copy()->timezone('Asia/Riyadh');
@endphp
@section('subtitle'){{ $now->translatedFormat('l j F Y') }}@endsection
@section('actions')<a class="btn" href="{{ route('admin.jobs.create') }}"><i class="i i-plus"></i><span class="lbl">وظيفة جديدة</span></a><a class="btn ghost" href="{{ route('admin.posts.create') }}"><i class="i i-plus"></i><span class="lbl">مقال</span></a>@endsection
@section('content')
<div class="hello">
  <div><h2>{{ $hi }} يا {{ explode(' ', auth()->user()->name)[0] }}</h2><p>ده ملخص وظفنا النهارده.</p></div>
</div>

<div class="kpis k5">
  @foreach($kpis as [$label, $n, $url, $icon, $tone, $foot])
    <{{ $url ? 'a' : 'div' }} class="kpi" @if($url) href="{{ $url }}" @endif>
      <div class="k-top"><span class="k-ic {{ $tone && $n ? $tone : '' }}"><i class="i i-{{ $icon }}"></i></span>{{ $label }}</div>
      <div class="k-n">{{ number_format($n) }}</div>
      <div class="k-foot">{{ $foot }}</div>
    </{{ $url ? 'a' : 'div' }}>
  @endforeach
</div>

<div class="dash">
  <div>
    <section class="card">
      <div class="card-h"><h2>الوظايف المنشورة آخر 14 يوم</h2><a class="more" href="{{ route('admin.jobs.index') }}">كل الوظايف</a></div>
      <div class="chart-sum">
        <div><b>{{ number_format($week) }}</b><span>آخر 7 أيام</span></div>
        <div><b>{{ number_format($prevWeek) }}</b><span>الأسبوع اللي قبله</span></div>
        @if($prevWeek)<div><b style="color:{{ $week >= $prevWeek ? 'var(--green)' : 'var(--red)' }}">{{ $week >= $prevWeek ? '+' : '' }}{{ round(($week - $prevWeek) / $prevWeek * 100) }}%</b><span>الفرق</span></div>@endif
      </div>
      <div class="chart" role="img" aria-label="عدد الوظايف المنشورة كل يوم آخر 14 يوم">
        @foreach($chart as $d)
          <div class="bar {{ $loop->last ? 'today' : '' }}" tabindex="0"><span style="height:{{ max(1, round($d['n'] / $max * 100)) }}%"></span><em class="tip" style="font-style:normal">{{ $d['date']->translatedFormat('l j M') }}: {{ $d['n'] }} وظيفة</em></div>
        @endforeach
      </div>
      <div class="chart-x" aria-hidden="true">@foreach($chart as $d)<span>{{ $loop->index % 2 === 1 || $loop->last ? $d['date']->format('j') : '' }}</span>@endforeach</div>
      <table class="sr"><tr><th>اليوم</th><th>الوظايف</th></tr>@foreach($chart as $d)<tr><td>{{ $d['date']->format('Y-m-d') }}</td><td>{{ $d['n'] }}</td></tr>@endforeach</table>
    </section>

    <section class="card">
      <div class="card-h"><h2>الأكتر مشاهدة</h2></div>
      <ol class="rank">
        @forelse($mostViewed as $j)
          <li><a href="{{ route('admin.jobs.edit', $j) }}" title="{{ $j->title }}">{{ $j->title }}</a><span class="v"><i class="i i-eye"></i>{{ number_format($j->views) }}</span></li>
        @empty
          <li class="empty" style="display:block">لسه مفيش مشاهدات.</li>
        @endforelse
      </ol>
    </section>

    @if($google)
    @if($google['tiles'])
    <section class="card">
      <div class="card-h"><h2>جوجل آخر 28 يوم</h2><a class="more" href="{{ route('admin.google.ga') }}">التفاصيل</a></div>
      <div class="g-tiles">
        @foreach($google['tiles'] as [$label, $n, $d, $url])
          <a href="{{ $url }}"><span>{{ $label }}</span><b>{{ number_format($n) }}</b>@if($d !== null)<em style="color:{{ $d >= 0 ? 'var(--green)' : 'var(--red)' }}">{{ $d >= 0 ? '+' : '' }}{{ $d }}%</em>@endif</a>
        @endforeach
      </div>
    </section>
    @endif
    @if($google['kw'])
    <section class="card">
      <div class="card-h"><h2>كلمات قريبة من الصفحة الأولى</h2><a class="more" href="{{ route('admin.keywords', ['tab' => 'gsc']) }}">كل الفرص</a></div>
      <ol class="rank">
        @foreach($google['kw'] as $k)
          <li><a href="{{ $k['page'] }}" target="_blank" rel="noopener" title="{{ $k['page'] }}">{{ $k['q'] }}</a><span class="v" title="الترتيب الحالي · مرات الظهور">#{{ round($k['pos']) }} · {{ number_format($k['impr']) }} ظهور</span></li>
        @endforeach
      </ol>
      <p class="muted small" style="margin:10px 0 0">لو حسّنت الصفحة دي للكلمة، ممكن تطلع في أول 3 نتايج وتجيب ضغطات أكتر.</p>
    </section>
    @endif
    @endif

  </div>

  <div>
    <section class="card">
      <div class="card-h"><h2>شغل السيو المستني</h2></div>
      <ul class="tasks">
        @foreach($todo as [$label, $n, $url])
          @php $total = str_contains($label, 'مقالات') ? $postsCount : $openCount; $done = $total ? round(($total - $n) / $total * 100) : 100; @endphp
          <li>
            <span class="t-ic {{ $n ? '' : 'ok' }}"><i class="i i-{{ $n ? 'alert' : 'check' }}"></i></span>
            <div class="t-body"><div>@if($n)<a href="{{ $url }}" style="color:inherit">{{ $label }}</a>@else{{ $label }}@endif</div><div class="meter"><i class="{{ $n ? '' : 'ok' }}" style="width:{{ $done }}%"></i></div></div>
            <span class="t-n">{{ number_format($n) }}</span>
          </li>
        @endforeach
        <li><span class="t-ic {{ $expiring ? '' : 'ok' }}"><i class="i i-clock"></i></span><div class="t-body"><div>وظايف هتنتهي خلال 3 أيام</div></div><span class="t-n">{{ $expiring }}</span></li>
      </ul>
    </section>


    @if(auth()->user()->isAdmin())
    <section class="card">
      <div class="card-h"><h2>الفريق</h2><a class="more" href="{{ route('admin.activity.index') }}">سجل النشاط</a></div>
      <ul class="people">
        @foreach($live as $v)
          <li><span class="av live">{{ mb_substr($v->user_name, 0, 1) }}</span><div class="what"><b>{{ $v->user_name }}</b><span>فاتح اللوحة دلوقتي · {{ $v->duration() }}</span></div></li>
        @endforeach
        @forelse($recentActions as $a)
          <li><span class="av">{{ mb_substr($a->user_name, 0, 1) }}</span><div class="what"><b>{{ $a->user_name }}</b><span>{{ $a->label }}@if($a->subject) · {{ $a->subject }}@endif</span></div><time datetime="{{ $a->created_at->toIso8601String() }}">{{ $t($a->created_at)->format('g:i a') }}</time></li>
        @empty
          @if($live->isEmpty())<li class="empty" style="display:block">لسه مفيش نشاط متسجل.</li>@endif
        @endforelse
      </ul>
    </section>
    @endif

    @if($topRedirects->isNotEmpty())
    <section class="card">
      <div class="card-h"><h2>روابط قديمة اتحوّلت مؤخرًا</h2></div>
      <ol class="rank">@foreach($topRedirects as $r)<li><a dir="ltr" style="text-align:left" href="{{ route('admin.redirects.index', ['q' => $r->from_path]) }}">/{{ $r->from_path }}</a><span class="v">{{ $r->hits }} مرة</span></li>@endforeach</ol>
    </section>
    @endif
  </div>
</div>
    <section class="card">
      <div class="card-h"><h2>آخر الوظائف</h2><a class="more" href="{{ route('admin.jobs.index') }}">عرض الكل</a></div>
      <div class="tbl"><table>
        <tr><th>الوظيفة</th><th>الشركة</th><th>المكان</th><th>الحالة</th><th>اتضافت</th></tr>
        @forelse($latest as $j)
          <tr><td><a href="{{ route('admin.jobs.edit', $j) }}">{{ \Illuminate\Support\Str::limit($j->title, 60) }}</a></td><td class="small">{{ $j->company?->name }}</td><td class="small">{{ $j->placeLabel() }}</td>
          <td><span class="badge {{ $j->status }}">{{ ['published' => 'منشورة', 'draft' => 'مسودة', 'pending' => 'مراجعة'][$j->status] ?? $j->status }}</span></td><td class="muted small" style="white-space:nowrap">{{ $j->created_at?->diffForHumans() }}</td></tr>
        @empty
          <tr><td colspan="5" class="empty">لسه مفيش وظايف. <a href="{{ route('admin.jobs.create') }}">ضيف أول وظيفة</a></td></tr>
        @endforelse
      </table></div>
    </section>
@endsection
