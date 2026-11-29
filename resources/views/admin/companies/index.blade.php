@extends('admin.layout', ['title' => 'الشركات'])
@section('actions')<a class="btn" href="{{ route('admin.companies.create') }}">+ شركة</a>@endsection
@section('content')
@include('admin.partials.search', ['placeholder' => 'دوّر باسم الشركة'])
<div class="tbl"><table>
  <tr><th>الشركة</th><th>الوظائف</th><th>موثقة</th><th></th></tr>
  @forelse($companies as $c)
    <tr>
      <td><a href="{{ route('admin.companies.edit', $c) }}"><b>{{ $c->name }}</b></a></td>
      <td>{{ $c->jobs_count }}</td>
      <td>@if($c->verified)<span class="badge good">موثقة</span>@endif</td>
      <td><a class="small" href="{{ $c->url() }}" target="_blank" rel="noopener">عرض ↗</a></td>
    </tr>
  @empty
    <tr><td colspan="4" class="muted" style="padding:24px;text-align:center">مفيش شركات. <a href="{{ route('admin.companies.create') }}">ضيف شركة</a></td></tr>
  @endforelse
</table></div>
@include('admin.partials.pager', ['items' => $companies])
@endsection
