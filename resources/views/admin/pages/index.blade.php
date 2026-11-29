@extends('admin.layout', ['title' => 'الصفحات'])
@section('actions')<a class="btn" href="{{ route('admin.pages.create') }}">+ صفحة جديدة</a>@endsection
@section('content')
@include('admin.partials.search', [])
<div class="tbl"><table>
  <tr><th>الصفحة</th><th>الرابط</th><th>الحالة</th><th></th></tr>
  @forelse($pages as $p)
    <tr>
      <td><a href="{{ route('admin.pages.edit', $p) }}"><b>{{ $p->title }}</b></a></td>
      <td dir="ltr" class="small muted" style="text-align:left">/{{ $p->slug }}</td>
      <td><span class="badge {{ $p->status }}">{{ $p->status === 'published' ? 'منشورة' : 'مسودة' }}</span></td>
      <td>@if($p->status === 'published')<a class="small" href="{{ $p->url() }}" target="_blank" rel="noopener">عرض ↗</a>@endif</td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted" style="padding:24px;text-align:center">مفيش صفحات. <a href="{{ route('admin.pages.create') }}">اعمل صفحة</a></td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $pages])
@endsection
