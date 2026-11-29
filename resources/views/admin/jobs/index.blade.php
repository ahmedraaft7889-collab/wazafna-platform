@extends('admin.layout', ['title' => 'الوظائف'])
@section('actions')<a class="btn" href="{{ route('admin.jobs.create') }}">+ وظيفة جديدة</a>@endsection
@section('content')
@include('admin.partials.search', ['placeholder' => 'دوّر بالعنوان أو رقم الوظيفة', 'statuses' => ['published' => 'منشورة', 'pending' => 'مستنية مراجعة', 'draft' => 'مسودة']])
<div class="tbl"><table>
  <tr><th>#</th><th>الوظيفة</th><th>الشركة</th><th>المكان</th><th>الحالة</th><th>المشاهدات</th><th></th></tr>
  @forelse($jobs as $j)
    <tr>
      <td class="muted small">{{ $j->id }}</td>
      <td><a href="{{ route('admin.jobs.edit', $j) }}"><b>{{ \Illuminate\Support\Str::limit($j->title, 80) }}</b></a>
        <div class="small muted">{{ $j->category?->name }} @if($j->featured)· <span class="badge warn">مميزة</span>@endif @if(!$j->focus_keyword)· <span class="badge bad">من غير كلمة مفتاحية</span>@endif</div></td>
      <td>{{ $j->company?->name }}</td>
      <td>{{ $j->placeLabel() }}</td>
      <td>@if($j->status === 'published' && $j->isExpired())<span class="badge expired">منتهية</span>@else<span class="badge {{ $j->status }}">{{ ['published' => 'منشورة', 'draft' => 'مسودة', 'pending' => 'مراجعة'][$j->status] ?? $j->status }}</span>@endif</td>
      <td class="muted">{{ number_format($j->views) }}</td>
      <td style="white-space:nowrap">@if($j->status === 'pending')<form method="post" action="{{ route('admin.jobs.approve', $j) }}">@csrf<button class="btn sm">انشرها</button></form>@endif
        @if($j->status === 'published')<a class="small" href="{{ $j->url() }}" target="_blank" rel="noopener">عرض ↗</a>@endif</td>
    </tr>
  @empty
    <tr><td colspan="7" class="muted" style="padding:24px;text-align:center">مفيش وظائف هنا. @if($q || request('status') || request('seo'))<a href="{{ route('admin.jobs.index') }}">شيل الفلتر</a>@else<a href="{{ route('admin.jobs.create') }}">انشر أول وظيفة</a>@endif</td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $jobs])
@endsection
