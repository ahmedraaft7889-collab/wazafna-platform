@extends('admin.layout', ['title' => 'الرئيسية'])
@section('actions')<a class="btn" href="{{ route('admin.jobs.create') }}">+ وظيفة جديدة</a><a class="btn ghost" href="{{ route('admin.posts.create') }}">+ مقال</a>@endsection
@section('content')
<div class="stats">
  @foreach($stats as [$label, $n, $url])
    @if($url)<a class="stat" href="{{ $url }}"><b>{{ number_format($n) }}</b>{{ $label }}</a>
    @else<div class="stat"><b>{{ number_format($n) }}</b>{{ $label }}</div>@endif
  @endforeach
</div>
<div class="row" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));align-items:start">
  <div class="card">
    <h2>شغل السيو اللي مستنيك</h2>
    <table>
      @foreach($todo as [$label, $n, $url])
        <tr><td>{{ $label }}</td><td style="width:80px"><span class="badge {{ $n ? 'warn' : 'good' }}">{{ number_format($n) }}</span></td><td style="width:70px">@if($n)<a href="{{ $url }}">ظبّطها</a>@endif</td></tr>
      @endforeach
      <tr><td>وظائف هتنتهي خلال 3 أيام</td><td><span class="badge">{{ $expiring }}</span></td><td></td></tr>
    </table>
  </div>
  <div class="card">
    <h2>أكتر الوظائف مشاهدة</h2>
    <table>
      @forelse($mostViewed as $j)
        <tr><td><a href="{{ route('admin.jobs.edit', $j) }}">{{ \Illuminate\Support\Str::limit($j->title, 60) }}</a></td><td class="muted">{{ number_format($j->views) }}</td></tr>
      @empty <tr><td class="muted">لسه مفيش مشاهدات.</td></tr>
      @endforelse
    </table>
  </div>
</div>
<div class="card">
  <h2>آخر الوظائف</h2>
  <div class="tbl"><table>
    <tr><th>الوظيفة</th><th>الشركة</th><th>المكان</th><th>الحالة</th><th>اتضافت</th></tr>
    @foreach($latest as $j)
      <tr><td><a href="{{ route('admin.jobs.edit', $j) }}">{{ \Illuminate\Support\Str::limit($j->title, 70) }}</a></td><td>{{ $j->company?->name }}</td><td>{{ $j->placeLabel() }}</td>
      <td><span class="badge {{ $j->status }}">{{ ['published' => 'منشورة', 'draft' => 'مسودة', 'pending' => 'مراجعة'][$j->status] ?? $j->status }}</span></td><td class="muted small">{{ $j->created_at?->diffForHumans() }}</td></tr>
    @endforeach
  </table></div>
</div>
@if($topRedirects->isNotEmpty())
<div class="card">
  <h2>آخر روابط قديمة اتحوّلت</h2>
  <table>@foreach($topRedirects as $r)<tr><td dir="ltr" class="small" style="text-align:left">/{{ $r->from_path }}</td><td class="muted small">{{ $r->hits }} مرة</td></tr>@endforeach</table>
</div>
@endif
@endsection
