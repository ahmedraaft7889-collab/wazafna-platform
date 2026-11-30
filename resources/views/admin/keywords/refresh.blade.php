@extends('admin.layout', ['title' => 'فرص الكلمات'])
@php $path = fn ($u) => urldecode(preg_replace('#^https?://[^/]+#', '', $u)) ?: '/'; @endphp
@section('subtitle')مقالات وصفحات لو حدّثتها هترجع تجيب زيارات @endsection
@section('content')
<div class="kw-tabs">
  @include('admin.keywords._tabs')
  <span class="muted small">اللينكات بتتفحص كل يوم 3:20 الفجر @if($linksAt)· آخر فحص {{ \Illuminate\Support\Carbon::parse($linksAt)->diffForHumans() }}@endif</span>
</div>

<section class="card">
  <div class="card-h"><h2>صفحات ضغطاتها نازلة</h2><span class="muted small">آخر 28 يوم مقارنة بالـ 28 اللي قبلهم</span></div>
  <p class="muted small" style="margin:0 0 10px">حدّث المعلومات، زوّد فقرة أو أسئلة شائعة، وشوف الكلمات اللي الصفحة بتظهر بيها في لوحة السيو جوه المحرر.</p>
  <div class="tbl"><table>
    <tr><th>الصفحة</th><th>ضغطات</th><th>قبلها</th><th>الترتيب</th><th></th></tr>
    @forelse($decay as $d)
      <tr>
        <td style="max-width:340px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><a href="{{ $d['url'] }}" target="_blank" rel="noopener" dir="ltr" title="{{ $path($d['url']) }}">{{ $d['post']?->title ?? $path($d['url']) }}</a></td>
        <td>{{ number_format($d['clicks']) }} <b style="color:var(--red)">-{{ $d['drop'] }}%</b></td>
        <td>{{ number_format($d['prev_clicks']) }}</td>
        <td>{{ $d['pos'] ?: '—' }} <span class="muted small">(كان {{ $d['prev_pos'] }})</span></td>
        <td>@if($d['post'])<a class="btn sm" href="{{ route('admin.posts.edit', $d['post']) }}">حدّث المقالة</a>@endif</td>
      </tr>
    @empty
      <tr><td colspan="5" class="empty">مفيش صفحات نازلة. 👌</td></tr>
    @endforelse
  </table></div>
</section>

<section class="card">
  <div class="card-h"><h2>لينكات مكسورة</h2><span class="badge {{ count($broken) ? 'bad' : 'good' }}">{{ count($broken) }}</span></div>
  <div class="tbl"><table>
    <tr><th>اللينك</th><th>الرد</th><th>موجود في</th></tr>
    @forelse($broken as $b)
      <tr>
        <td style="max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" dir="ltr"><a href="{{ $b['url'] }}" target="_blank" rel="noopener nofollow">{{ urldecode($b['url']) }}</a></td>
        <td>{{ $b['status'] ?? 'مش موجود' }}</td>
        <td>@foreach($b['in'] as [$type, $id, $title])<a class="badge" href="{{ $type === 'post' ? route('admin.posts.edit', $id) : route('admin.pages.edit', $id) }}">{{ \Illuminate\Support\Str::limit($title, 40) }}</a> @endforeach</td>
      </tr>
    @empty
      <tr><td colspan="3" class="empty">مفيش لينكات مكسورة @if(! $linksAt)(أول فحص هيتعمل الفجر)@endif.</td></tr>
    @endforelse
  </table></div>
</section>

<section class="card">
  <div class="card-h"><h2>مقالات ماتحدثتش من سنة</h2><span class="muted small">{{ $old->count() }}</span></div>
  <p class="muted small" style="margin:0 0 10px">جوجل بيحب المحتوى المتحدث، وخصوصًا الرواتب والشروط والمواعيد. حدّث الأرقام والسنة في العنوان.</p>
  <div class="tbl"><table>
    <tr><th>المقالة</th><th>آخر تحديث</th><th></th></tr>
    @forelse($old as $p)
      <tr><td><a href="{{ $p->url() }}" target="_blank" rel="noopener">{{ $p->title }}</a></td><td>{{ $p->fresh_at?->diffForHumans() }}</td><td><a class="btn sm ghost" href="{{ route('admin.posts.edit', $p) }}">حدّث</a></td></tr>
    @empty
      <tr><td colspan="3" class="empty">كل المقالات متحدثة.</td></tr>
    @endforelse
  </table></div>
</section>
@endsection
