@extends('admin.layout', ['title' => $title])
@section('content')
<div class="edit-grid">
  <div class="tbl"><table>
    <tr><th>الاسم</th><th>الرابط</th>@if($kind === 'locations')<th>الدولة</th>@endif @if($kind !== 'post-categories')<th>وظائف شغالة</th>@endif<th></th></tr>
    @forelse($terms as $t)
      <tr>
        <td><a href="{{ route('admin.terms.edit', [$kind, $t->id]) }}"><b>{{ $t->name }}</b></a>@if($kind !== 'post-categories' && !$t->intro) <span class="badge warn">من غير نص تعريفي</span>@endif</td>
        <td dir="ltr" class="small muted" style="text-align:left">{{ $t->slug }}</td>
        @if($kind === 'locations')<td>{{ $t->country?->name }}</td>@endif
        @if($kind !== 'post-categories')<td>{{ $t->jobs_count }}</td>@endif
        <td>
          <form method="post" action="{{ route('admin.terms.destroy', [$kind, $t->id]) }}" data-confirm="هتمسح «{{ $t->name }}»؟">@csrf @method('delete')<button class="btn danger sm">امسح</button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="5" class="muted" style="padding:24px;text-align:center">لسه مفيش. ضيف من الخانة اللي على الجنب.</td></tr>
    @endforelse
  </table></div>
  <form class="card sticky" method="post" action="{{ route('admin.terms.store', $kind) }}">
    @csrf
    <h2>إضافة {{ $one }}</h2>
    @include('admin.terms.fields')
    <button class="btn">ضيف {{ $one }}</button>
  </form>
</div>
@endsection
