@extends('admin.layout', ['title' => 'فرص الكلمات'])
@php
  use App\Support\GoogleLabels as L;
  $geoName = fn ($g) => L::country($g);
  $st = fn ($k) => $status['kw.'.$k.'.status'] ?? null;
  $when = fn ($k) => ($s = $st($k)) && $s->fetched_at ? \Illuminate\Support\Carbon::parse($s->fetched_at)->diffForHumans() : 'لسه';
  $path = fn ($u) => urldecode(preg_replace('#^https?://[^/]+#', '', $u)) ?: '/';
  $maxScore = max(1, $rows->max('score') ?? 1);
  $link = fn ($extra) => route('admin.keywords', array_filter(array_merge(['tab' => $tab, 'geo' => $geo, 'q' => request('q')], $extra), fn ($v) => $v !== null && $v !== ''));
  $newPost = fn ($q) => route('admin.posts.create', ['title' => $q]);
@endphp
@section('subtitle')كلمات عليها بحث في الخليج ومصر، وإيه اللي تعمله في كل واحدة @endsection
@section('actions')
  <form method="post" action="{{ route('admin.keywords.refresh') }}">@csrf<button class="btn ghost"><i class="i i-clock"></i><span class="lbl">حدّث دلوقتي</span></button></form>
@endsection
@section('content')

<div class="kw-tabs">
  <nav class="seg" aria-label="المصدر">
    <a href="{{ route('admin.keywords', ['tab' => 'suggest']) }}" @if($tab==='suggest') aria-current="page" @endif>الناس بتدوّر على إيه <small>{{ $counts['suggest'] }}</small></a>
    <a href="{{ route('admin.keywords', ['tab' => 'trends']) }}" @if($tab==='trends') aria-current="page" @endif>ترند النهارده <small>{{ $counts['trends'] }}</small></a>
    <a href="{{ route('admin.keywords', ['tab' => 'gsc']) }}" @if($tab==='gsc') aria-current="page" @endif>قريبين من الصفحة الأولى <small>{{ $counts['gsc'] }}</small></a>
  </nav>
  <span class="muted small">
    @if($tab==='suggest') اقتراحات جوجل لكل دولة · بتتحدث كل يوم الفجر · آخر تحديث {{ $when('suggest') }}
    @elseif($tab==='trends') ترند جوجل اليومي · كل ساعة · آخر تحديث {{ $when('trends') }}
    @else من سيرش كونسول آخر 28 يوم · كل يوم · آخر تحديث {{ $when('gsc') }} @endif
  </span>
</div>

@if(($s = $st($tab)) && $s->error)<div class="flash bad"><i class="i i-alert"></i><span>{{ $s->error }}</span></div>@endif

<p class="muted" style="margin:0 0 12px">
  @if($tab==='suggest') دي الجمل اللي جوجل بيكمّلها للناس لما يكتبوا «وظائف…» أو «راتب…» أو «كيف اقدم…». كل ما الكلمة تطلع أعلى وفي دول أكتر، كل ما البحث عليها أكتر. الأزرق = طالعة في أول 3 اقتراحات في الدولة دي.
  @elseif($tab==='trends') أكتر حاجات الناس بتدوّر عليها النهارده. بنوريك اللي يخص الشغل والرواتب والإجازات بس، وتقدر تشوف الكل. مقالة سريعة عن ترند بتجيب زيارات كبيرة في ساعات.
  @else كلمات جوجل بيظهرك فيها وترتيبك من 4 لـ 20. «ضغطات زيادة» = تقريبًا كام ضغطة هتكسب في الشهر لو طلعت التالت. ابدأ من فوق.@endif
</p>

<form class="filters" method="get">
  <input type="hidden" name="tab" value="{{ $tab }}">
  <input type="search" name="q" value="{{ request('q') }}" placeholder="دوّر في الكلمات (مثلًا: الرياض، معلم، راتب)" aria-label="بحث في الكلمات">
  @if($tab !== 'gsc')
  <select name="geo" aria-label="الدولة" onchange="this.form.submit()">
    <option value="">كل الدول</option>
    @foreach(\App\Services\Keywords\Ideas::GEOS as $g)<option value="{{ $g }}" @selected($geo === $g)>{{ $geoName($g) }}</option>@endforeach
  </select>
  @endif
  @if($tab==='trends')
    <a class="btn ghost" href="{{ $link(['all' => $jobsOnly ? 1 : null]) }}">{{ $jobsOnly ? 'اعرض كل الترند' : 'اللي يخص الشغل بس' }}</a>
  @endif
  <button class="btn ghost">بحث</button>
</form>

@if($tab==='gsc' && ! $gscReady)
  <section class="card" style="text-align:center;padding:30px 20px"><p class="muted" style="margin:0 0 12px">التبويب ده محتاج ربط جوجل.</p><a class="btn" href="{{ route('admin.google.settings') }}">اربط جوجل</a></section>
@else
<section class="card">
  <div class="card-h"><h2>{{ number_format($total) }} كلمة</h2>@if($total > 150)<span class="muted small">بنعرض أول 150</span>@endif</div>
  <div class="tbl"><table>
    @if($tab==='suggest')
      <tr><th>الكلمة</th><th>قوة البحث</th><th>الدول</th><th>عندنا</th><th></th></tr>
    @elseif($tab==='trends')
      <tr><th>الترند</th><th>الدولة</th><th>بحث تقريبي</th><th>عندنا</th><th></th></tr>
    @else
      <tr><th>الكلمة</th><th>ظهور</th><th>ضغطات</th><th>الترتيب</th><th>ضغطات زيادة</th><th>الصفحة</th></tr>
    @endif

    @forelse($rows as $r)
      <tr>
        <td><span class="kw-q">{{ $r['q'] }}</span>
          @if($tab==='trends' && ! empty($r['news'][0]))<a class="kw-news" href="{{ $r['news'][0]['u'] }}" target="_blank" rel="noopener nofollow" title="{{ $r['news'][0]['t'] }}">{{ $r['news'][0]['s'] }}: {{ $r['news'][0]['t'] }}</a>@endif
        </td>
        @if($tab==='suggest')
          <td><span class="kw-heat" aria-hidden="true"><i style="width:{{ max(6, round($r['score'] / $maxScore * 100)) }}%"></i></span> <span class="muted small">{{ $r['score'] }}</span></td>
          <td><div class="kw-geos">@foreach($r['geos'] as $g => $rank)<span class="{{ $rank <= 3 ? 'top' : '' }}" title="ترتيب {{ $rank }} في اقتراحات {{ $geoName($g) }}">{{ $geoName($g) }}</span>@endforeach</div></td>
        @elseif($tab==='trends')
          <td>{{ $geoName($r['geo']) }}</td>
          <td>{{ $r['traffic'] ? number_format($r['traffic']).'+' : '—' }}</td>
        @else
          <td>{{ number_format($r['impr']) }}</td>
          <td>{{ number_format($r['clicks']) }}</td>
          <td><span class="badge {{ $r['pos'] <= 10 ? 'good' : 'warn' }}">{{ $r['pos'] }}</span></td>
          <td><b style="color:var(--green)">+{{ number_format($r['gain']) }}</b></td>
          <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><a href="{{ $r['page'] }}" target="_blank" rel="noopener" dir="ltr" title="{{ $path($r['page']) }}">{{ $path($r['page']) }}</a></td>
        @endif
        @if($tab !== 'gsc')
          <td class="small">
            @if($r['jobs'])<span class="badge good">{{ $r['jobs'] }} وظيفة</span>@endif
            @if($r['post'])<a class="badge published" href="{{ $r['post']['url'] }}" target="_blank" rel="noopener" title="{{ $r['post']['title'] }}">فيه مقالة</a>@endif
            @if(! $r['jobs'] && ! $r['post'])<span class="muted">مفيش</span>@endif
          </td>
          <td><div class="kw-do">
            @if(! $r['post'])<a class="btn" href="{{ $newPost($r['q']) }}"><i class="i i-plus"></i>اعمل مقالة</a>@endif
            <a class="btn ghost" href="https://www.google.com/search?q={{ urlencode($r['q']) }}&gl={{ strtolower($r['geo'] ?? $geo ?? 'sa') }}" target="_blank" rel="noopener" title="شوف المنافسين في جوجل"><i class="i i-search"></i></a>
          </div></td>
        @endif
      </tr>
    @empty
      <tr><td colspan="6" class="empty">@if(! $st($tab)) لسه ماتسحبش حاجة. @if($tab==='suggest')الاقتراحات بتتسحب كل يوم الفجر.@else دوس «حدّث دلوقتي».@endif @else مفيش كلمات بالفلتر ده. @endif</td></tr>
    @endforelse
  </table></div>
</section>
@endif
@endsection
