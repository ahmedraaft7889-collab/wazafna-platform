@extends('layouts.app', ['noindex' => true, 'title' => $title ?? 'حساب الشركة'])
@push('head')
<style>
.field{margin-bottom:14px}.field label{display:block;font-weight:600;font-size:15px;margin-bottom:4px}
.field input,.field select,.field textarea{width:100%;font:inherit;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:var(--ink)}
.field input:focus,.field select:focus,.field textarea:focus{outline:2px solid #93c5fd;border-color:#93c5fd}
.field input[dir=ltr]{text-align:left}.hint{font-size:14px;color:var(--muted);margin-top:3px}.err{color:#b91c1c;font-size:14px;margin-top:3px}
.row{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
.flash{background:#f0fdf4;border:1px solid #bbf7d0;color:var(--green);padding:10px 14px;border-radius:10px;margin-bottom:16px}.flash.bad{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
.emp-nav{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:18px;align-items:center}.emp-nav a{padding:6px 14px;border-radius:999px;background:#fff;border:1px solid var(--line);color:var(--ink);font-weight:600}
.emp-nav a.on{background:var(--blue);color:#fff;border-color:var(--blue)}.emp-nav form{margin-inline-start:auto}
table{width:100%;border-collapse:collapse;background:#fff}th,td{text-align:right;padding:10px;border-bottom:1px solid var(--line);vertical-align:top}th{font-size:14px;color:var(--muted);font-weight:600}
.tbl{border:1px solid var(--line);border-radius:12px;overflow:auto}
.badge{display:inline-block;border-radius:999px;padding:0 10px;font-size:13px;font-weight:700;background:#f1f5f9;color:var(--muted)}.badge.good{background:#dcfce7;color:var(--green)}.badge.warn{background:#fef3c7;color:#b45309}.badge.bad{background:#fee2e2;color:#b91c1c}
.meter{height:8px;background:#e2e8f0;border-radius:8px;overflow:hidden;margin:6px 0}.meter i{display:block;height:100%;background:var(--blue)}
.plans{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}.plan{display:flex;flex-direction:column}.plan.hl{border:2px solid var(--blue)}
.plan .price{font-size:30px;font-weight:800}.plan ul{padding-right:18px;flex:1}.plan .btn{width:100%}
.check{display:flex;gap:8px;align-items:center;font-weight:600}
</style>
@endpush
@section('content')
  @auth
  @if(auth()->user()->isEmployer())
  <nav class="emp-nav" aria-label="حساب الشركة">
    <a href="{{ route('employer.dashboard') }}" class="{{ request()->routeIs('employer.dashboard') ? 'on' : '' }}">وظايفي</a>
    <a href="{{ route('employer.jobs.create') }}" class="{{ request()->routeIs('employer.jobs.create') ? 'on' : '' }}">+ وظيفة جديدة</a>
    <a href="{{ route('employer.company') }}" class="{{ request()->routeIs('employer.company') ? 'on' : '' }}">بيانات الشركة</a>
    <a href="{{ route('employer.billing') }}" class="{{ request()->routeIs('employer.billing') ? 'on' : '' }}">الباقة والدفع</a>
    <form method="post" action="{{ route('employer.logout') }}">@csrf<button class="btn ghost" style="padding:6px 14px">خروج</button></form>
  </nav>
  @endif
  @endauth
  @if(session('ok'))<div class="flash" role="status">{{ session('ok') }}</div>@endif
  @if(session('bad'))<div class="flash bad" role="alert">{{ session('bad') }}</div>@endif
  @yield('body')
@endsection
