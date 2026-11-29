@extends('layouts.app', ['title' => $title, 'noindex' => true])
@section('content')
<div class="card" style="max-width:620px">
  <h1>{{ $title }}</h1>
  <p>{{ $text }}</p>
  <p style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="btn" href="{{ route('jobs.index') }}">شوف أحدث الوظايف</a>
    @if(!empty($resubscribe))<a class="btn ghost" href="{{ route('alerts.edit', $sub->token) }}">رجّع اشتراكي</a>
    @else<a class="btn ghost" href="{{ route('alerts.edit', $sub->token) }}">غيّر الإعدادات</a>@endif
  </p>
</div>
@endsection
