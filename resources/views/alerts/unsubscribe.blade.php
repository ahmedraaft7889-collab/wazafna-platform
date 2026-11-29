@extends('layouts.app', ['title' => 'إلغاء الاشتراك', 'noindex' => true])
@section('content')
<div class="card" style="max-width:620px">
  <h1>إلغاء الاشتراك</h1>
  <p>هتوقف كل الإيميلات اللي بتوصل {{ $sub->email }} من وظفنا (التنبيهات والنشرة).</p>
  <form method="post" action="{{ route('alerts.unsubscribe.do', $sub->token) }}" style="display:flex;gap:8px;flex-wrap:wrap">@csrf
    <button class="btn">ألغِ اشتراكي</button>
    <a class="btn ghost" href="{{ route('alerts.edit', $sub->token) }}">لا، عايز أغيّر المجال بس</a>
  </form>
</div>
@endsection
