@extends('admin.layout', ['title' => 'تعديل '.$one.': '.$term->name])
@section('content')
<form class="card" style="max-width:760px" method="post" action="{{ route('admin.terms.update', [$kind, $term->id]) }}">
  @csrf @method('put')
  @include('admin.terms.fields')
  <button class="btn">احفظ</button> <a class="btn ghost" href="{{ route('admin.terms.index', $kind) }}">رجوع</a>
  <p class="hint">لو غيّرت الرابط، القديم بيتحوّل 301 للجديد تلقائي.</p>
</form>
@endsection
