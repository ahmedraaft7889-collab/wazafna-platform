@extends('admin.layout', ['title' => 'المقالات'])
@section('actions')<a class="btn" href="{{ route('admin.posts.create') }}">+ مقال جديد</a>@endsection
@section('content')
@include('admin.partials.search', ['statuses' => ['published' => 'منشور', 'draft' => 'مسودة']])
<div class="tbl"><table>
  <tr><th>المقال</th><th>القسم</th><th>الحالة</th><th>اتنشر</th><th></th></tr>
  @forelse($posts as $p)
    <tr>
      <td><a href="{{ route('admin.posts.edit', $p) }}"><b>{{ $p->title }}</b></a>@if(!$p->focus_keyword) <span class="badge bad">من غير كلمة مفتاحية</span>@endif</td>
      <td>{{ $p->category?->name }}</td>
      <td><span class="badge {{ $p->status }}">{{ $p->status === 'published' ? 'منشور' : 'مسودة' }}</span></td>
      <td class="muted small">{{ $p->published_at?->format('Y-m-d') }}</td>
      <td>@if($p->status === 'published')<a class="small" href="{{ $p->url() }}" target="_blank" rel="noopener">عرض ↗</a>@endif</td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted" style="padding:24px;text-align:center">مفيش مقالات هنا. <a href="{{ route('admin.posts.create') }}">اكتب مقال</a></td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $posts])
@endsection
